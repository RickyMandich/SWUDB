<?php

namespace App\Jobs;

use App\Models\Card;
use App\Models\CardTrait;
use App\Models\Expansion;
use App\Models\SystemError;
use App\Services\CardScanRun;
use App\Services\SwuCardMapper;
use App\Services\TelegramService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PAGE job of the card scan (piano 42). Downloads ONE page of the official card database
 * (back.starwarsunlimited.com, filter `all`: three groups, leaders / bases / other, each with its own pagination,
 * one element per printing), skips the printings that did not change since the last scan (cards.swu_hash),
 * and queues one ImportCardJob per new or changed card. Page 1 queues all the other pages, so pages download in parallel.
 * Job PAGINA dello scan carte (piano 42). Scarica UNA pagina del database carte ufficiale
 * (back.starwarsunlimited.com, filtro `all`: tre gruppi, leader / basi / altre, ognuno con la sua paginazione,
 * un elemento per stampa), salta le stampe invariate dall'ultimo scan (cards.swu_hash)
 * e accoda un ImportCardJob per ogni carta nuova o cambiata. La pagina 1 accoda tutte le altre, così le pagine si scaricano in parallelo.
 *
 * Variants wait for their original card: if it is not in the DB yet, the variant waits in a list (CardScanRun)
 * and is queued when all the other cards are done. The scan ends in CardScanRun::advance().
 */
class ImportCardsFromSwuApiJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public const DEFAULT_API_URL = 'https://back.starwarsunlimited.com/api/card-database/cards';

    /** Per group: a page holds up to 3 times this many printings (leaders + bases + other). */
    public const DEFAULT_PAGE_LIMIT = 34;

    public const DEFAULT_SORT = '-set._order';

    /** Coda dedicata allo scan: le altre attività (mail, notifiche) non restano dietro migliaia di job. */
    public const QUEUE = 'scan';

    public const PRINTING_VARIANT = 'variant';

    /** Chiave del lock: contiene il runId dello scan in corso. */
    public const LOCK_KEY = 'cards-import:running';

    /** Il lock scade da solo se uno scan muore senza liberarlo. */
    public const LOCK_SECONDS = 10800;

    /** Avvio del primo scan non ancora concluso: resta finché uno scan arriva in fondo. */
    public const UNFINISHED_KEY = 'cards-import:unfinished-since';

    public const EMAIL_CARDS_LIMIT = 100;

    public const EMAIL_ERRORS_LIMIT = 50;

    // retry_after (DB_QUEUE_RETRY_AFTER, 720 s) deve restare maggiore del timeout: altrimenti la coda riassegna il job mentre gira ancora.
    public $tries = 4;

    public $backoff = [30, 90, 240];

    public $timeout = 300;

    /** Identifica lo scan: resta uguale su tutte le pagine e su ogni tentativo. */
    public string $runId;

    /** True solo per il job che avvia lo scan (manda il messaggio "Scan avviato..."). */
    public bool $startsRun;

    public function __construct(public int $page = 1, ?string $runId = null)
    {
        $this->startsRun = $runId === null;
        $this->runId = $runId ?? (string) Str::uuid();
        $this->onQueue(self::QUEUE);
    }

    public function handle(TelegramService $telegram): void
    {
        $chatId = config('services.telegram.admin_chat_id');
        $run = new CardScanRun($this->runId);

        if (! $this->acquireLock()) {
            Log::warning("Scan {$this->runId}: un altro scan è già in corso, pagina {$this->page} non elaborata");
            if ($this->startsRun) {
                $telegram->sendMessage($chatId, 'Scan già in corso: non ne avvio un altro.');
            }

            return;
        }

        $state = $run->state();
        if ($state === null) {
            $progress = $this->startsRun ? $telegram->sendMessage($chatId, 'Scan avviato...') : null;
            $state = [
                // uno scan ripreso dopo un'interruzione riparte dalla data di quello interrotto,
                // così le carte già salvate allora contano ancora come nuove (desideri ed email)
                'started_at' => Cache::rememberForever(self::UNFINISHED_KEY, fn () => now()->startOfSecond()->toIso8601String()),
                'message_id' => $progress?->messageId,
            ];
            $run->putState($state);
            if (! $this->startsRun) {
                Log::warning("Scan {$this->runId}: stato perso (cache svuotata?), si riparte dall'avvio del primo scan non concluso, se noto");
            }
        }

        $startedAt = microtime(true);
        [$groups, $allDocs] = $this->fetchPage();
        $fetchSeconds = microtime(true) - $startedAt;

        // le tre liste hanno la stessa `page` ma un numero di pagine diverso: lo scan dura quanto la più lunga
        $lastPage = max(1, ...array_map(fn (array $group) => (int) ($group['totalPages'] ?? 0), $groups));

        if ($this->page === 1) {
            $state['total_pages'] = $lastPage;
            $state['expected'] = array_sum(array_map(fn (array $group) => (int) ($group['totalDocs'] ?? 0), $groups));
            $run->putState($state);
        }

        $startedAt = microtime(true);
        $stats = $this->dispatchCards($run, $allDocs);
        $processSeconds = microtime(true) - $startedAt;

        Cache::put($run->key("seen:{$this->page}"), count($allDocs), now()->addDay());

        Log::info("Scan {$this->runId}: pagina {$this->page}/{$lastPage} elaborata", $stats + [
            'scarica_s' => round($fetchSeconds, 1),
            'smista_s' => round($processSeconds, 1),
            'memoria_picco_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);

        // la pagina 1 accoda tutte le altre; Cache::add: se la pagina 1 viene rielaborata non si accodano due volte
        if ($this->page === 1) {
            for ($page = 2; $page <= $lastPage; $page++) {
                if (Cache::add($run->key("page-queued:{$page}"), true, now()->addDay())) {
                    self::dispatch($page, $this->runId);
                }
            }
        }

        // Cache::add: se la stessa pagina viene elaborata due volte (job riassegnato dalla coda mentre girava) conta una volta sola
        if (Cache::add($run->key("page-done:{$this->page}"), true, now()->addDay())) {
            $run->increment('pages_done');
        }

        // l'avanzamento su Telegram non si aggiorna a ogni pagina: con più worker sarebbero troppe modifiche al secondo
        if ($state['message_id'] && Cache::add($run->key('progress-throttle'), true, now()->addSeconds(5))) {
            $telegram->editMessage($chatId, $state['message_id'], "Scan in corso: pagine {$run->count('pages_done')}/{$state['total_pages']}, carte salvate {$run->count('processed')}");
        }

        $run->advance();
    }

    /**
     * Called by the queue when the page has failed all its attempts
     * Chiamato dalla coda quando la pagina ha esaurito i tentativi
     */
    public function failed(\Throwable $e): void
    {
        SystemError::create([
            'source' => self::class,
            'message' => "Scan interrotto alla pagina {$this->page}",
            'stack_trace' => $e->getTraceAsString(),
            'context' => [
                'error_message' => $e->getMessage(),
                'page' => $this->page,
                'run_id' => $this->runId,
            ],
        ]);

        app(TelegramService::class)->sendMessage(
            config('services.telegram.admin_chat_id'),
            "Scan interrotto alla pagina {$this->page}: {$e->getMessage()}. Per riprendere: php artisan cards:scan (le carte già salvate e invariate vengono saltate)"
        );

        $this->releaseLock();
    }

    /** @return array{0: array, 1: array} the three groups and all their printings / i tre gruppi e tutte le loro stampe */
    private function fetchPage(): array
    {
        $response = Http::timeout(60)->retry(3, 2000, throw: false)->get(config('services.swu.api_url', self::DEFAULT_API_URL), [
            'locale' => 'it',
            'page' => $this->page,
            'limit' => (int) config('services.swu.page_limit', self::DEFAULT_PAGE_LIMIT),
            'sort' => config('services.swu.sort', self::DEFAULT_SORT), // ordine fisso: senza, tra una pagina e l'altra una carta può saltare o ripetersi
            'filters[printingType]' => 'all', // l'API ignora (restituisce 0 carte) standard/reprint/variant: funzionano solo default e all, le stampe si dividono qui
        ]);

        if ($response->failed()) {
            // Lancia l'eccezione invece di fare "break": la coda ritenta la pagina e, se non basta, failed() lo segnala
            throw new \RuntimeException("Pagina {$this->page}: richiesta API fallita ({$response->status()})");
        }

        $payload = $response->json() ?? [];
        if (! array_intersect_key($payload, array_flip(['leaders', 'bases', 'other']))) {
            // forma diversa da quella attesa: meglio fermarsi con un messaggio chiaro che chiudere lo scan a 0 carte
            $keys = implode(', ', array_keys($payload)) ?: '(vuota)';
            throw new \RuntimeException("Pagina {$this->page}: risposta API inattesa, chiavi ricevute: {$keys}. Corpo: ".Str::limit($response->body(), 300));
        }

        $groups = array_map(fn (string $group) => (array) ($payload[$group] ?? []), ['leaders', 'bases', 'other']);

        return [$groups, array_merge(...array_map(fn (array $group) => $group['docs'] ?? [], $groups))];
    }

    /**
     * Maps the page, skips unchanged printings and queues the card jobs
     * Mappa la pagina, salta le stampe invariate e accoda i job carta
     *
     * @return array{carte: int, invariate: int, in_attesa: int, errori: int}
     */
    private function dispatchCards(CardScanRun $run, array $docs): array
    {
        $mapper = new SwuCardMapper;
        $items = [];
        $errors = 0;

        foreach ($docs as $doc) {
            $data = $mapper->map($doc);
            $data['is_variant'] = ($doc['printingType']['slug'] ?? null) === self::PRINTING_VARIANT;

            if (! $data['cid'] || ! $data['set']['code']) {
                $errors++;
                SystemError::create([
                    'source' => self::class,
                    'message' => 'Errore su carta '.($data['cid'] ?? '(senza identificativo)').' ('.($data['set']['code'] ?? 'Espansione Mancante').'-'.($data['number'] ?? 'Numero Mancante').')',
                    'context' => [
                        'error_message' => $data['cid'] ? 'set mancante nel payload' : 'identificativo (legacyUid o id) mancante nel payload',
                        'raw' => $doc,
                    ],
                ]);

                continue;
            }

            $data['hash'] = sha1(json_encode($data));
            $items[] = $data;
        }

        // una query per tutta la pagina: carte già a DB, con l'impronta salvata
        $existing = Card::whereIn('swu_id', array_filter(array_column($items, 'swu_id')))
            ->orWhereIn('cid', array_column($items, 'cid'))
            ->get(['id', 'cid', 'swu_id', 'swu_hash', 'front_art_path', 'back_art_path']);
        $bySwuId = $existing->whereNotNull('swu_id')->keyBy('swu_id');
        $byCid = $existing->keyBy('cid');

        $originalUids = collect($items)->where('is_variant', true)->pluck('original_uids')->flatten()->unique()->values()->all();
        $originals = $originalUids === []
            ? collect()
            : Card::whereIn('cid', $originalUids)->whereNull('original_card_id')->pluck('cid')->flip();

        $toSave = [];
        $waiting = [];
        $unchanged = 0;

        foreach ($items as $data) {
            $card = $bySwuId[$data['swu_id']] ?? $byCid[$data['cid']] ?? null;

            // stesso legacyUid ma già legato a un'altra stampa: è una stampa diversa, non la stessa carta
            if ($card && $card->swu_id && $card->swu_id !== $data['swu_id']) {
                $card = null;
                $data['cid'] = substr((string) $data['swu_id'], -10);
            }

            if ($card && $card->swu_hash === $data['hash']) {
                $unchanged++;
                $this->queueMissingImages($card, $data);

                continue;
            }

            $hasOriginal = ! $data['is_variant'] || collect($data['original_uids'])->contains(fn ($uid) => $originals->has($uid));
            $data['is_new'] = $card === null;
            $hasOriginal ? $toSave[] = $data : $waiting[] = $data;
        }

        $this->ensureCatalog([...$toSave, ...$waiting]);

        // il contatore sale PRIMA di accodare: così lo scan non può risultare finito mentre i job sono ancora in coda
        $run->increment('pending', count($toSave));
        $run->increment('unchanged', $unchanged);
        $run->addWaiting($waiting);

        foreach ($toSave as $data) {
            ImportCardJob::dispatch($this->runId, $data);
        }

        return ['carte' => count($toSave), 'invariate' => $unchanged, 'in_attesa' => count($waiting), 'errori' => $errors];
    }

    /** A card whose data didn't change can still miss an image (failed download in an earlier scan) */
    private function queueMissingImages(Card $card, array $data): void
    {
        if (ImportCardJob::skipsImages($data)) {
            return;
        }

        foreach (array_filter(['front' => $data['front_url'], 'back' => $data['back_url']]) as $side => $url) {
            if (! $card->{"{$side}_art_path"}) {
                DownloadCardImageJob::dispatch($card->id, $side, $url);
            }
        }
    }

    /**
     * Creates expansions, aspects and traits the page needs, once and under lock: parallel workers creating
     * the same aspect (unique name and order) would collide. The card jobs then only find them.
     * Crea espansioni, aspetti e tratti che servono alla pagina, una volta e sotto lock: più worker che creano
     * lo stesso aspetto (nome e ordine unici) si pesterebbero. I job carta poi li trovano già pronti.
     */
    private function ensureCatalog(array $cards): void
    {
        if ($cards === []) {
            return;
        }

        Cache::lock('cards-import:catalog', 60)->block(60, function () use ($cards) {
            $latestRotation = Expansion::max('rotation') ?? '0';

            foreach ($cards as $data) {
                if ($data['is_new']) {
                    $this->createExpansionIfMissing($data['set']['code'], $data['set'], $latestRotation);
                }
                foreach ($data['aspects'] as $aspect) {
                    ImportCardJob::findOrCreateAspect($aspect);
                }
                foreach (array_unique($data['traits']) as $name) {
                    CardTrait::firstOrCreate(['name' => $name]);
                }
            }
        });
    }

    private function createExpansionIfMissing(string $expansionCode, array $set, string $latestRotation): void
    {
        if (! Expansion::where('expansion', $expansionCode)->exists()) {
            // Se è un child set (es. SOROP, HMWWP, TSOR, JTLP), individua il core set genitore
            $mainExpansion = null;
            if (preg_match('/^(T)?(SOR|SHD|TWI|JTL|LOF|SEC|LAW|HMW|ASH)/', $expansionCode, $m)) {
                $mainExpansion = $m[2];
            }

            // il genitore deve esistere già (chiave esterna su se stessa); il set principale stesso può riferirsi a sé
            if ($mainExpansion !== null && $mainExpansion !== $expansionCode && ! Expansion::where('expansion', $mainExpansion)->exists()) {
                $mainExpansion = null;
            }

            Expansion::create([
                'expansion' => $expansionCode,
                'rotation' => $latestRotation,
                'legal_date' => $set['release_date'] ?? now()->toDateString(),
                'confirmed' => false,
                'group_main_expansion' => $mainExpansion,
            ]);
        }
    }

    private function acquireLock(): bool
    {
        if (Cache::add(self::LOCK_KEY, $this->runId, self::LOCK_SECONDS)) {
            return true;
        }

        if (Cache::get(self::LOCK_KEY) !== $this->runId) {
            return false;
        }

        Cache::put(self::LOCK_KEY, $this->runId, self::LOCK_SECONDS); // stesso scan: rinnova la scadenza

        return true;
    }

    private function releaseLock(): void
    {
        if (Cache::get(self::LOCK_KEY) === $this->runId) {
            Cache::forget(self::LOCK_KEY);
        }
    }
}
