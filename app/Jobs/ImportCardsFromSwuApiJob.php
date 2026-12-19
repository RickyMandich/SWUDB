<?php

namespace App\Jobs;

use App\Mail\AdminScanReportEmail;
use App\Mail\NewCardsEmail;
use App\Models\Aspect;
use App\Models\Card;
use App\Models\CardTrait;
use App\Models\Expansion;
use App\Models\SystemError;
use App\Models\User;
use App\Services\CardImageDownloader;
use App\Services\SwuCardMapper;
use App\Services\TelegramService;
use App\Services\WishlistFiller;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Imports ONE page of the official card database (back.starwarsunlimited.com: three groups, leaders / bases / other,
 * each with its own pagination, one element per printing), then queues itself for the next page
 * (the last page also sends the final notifications). Memory stays flat: no job holds more than 3 x SWU_PAGE_LIMIT printings.
 * Importa UNA pagina del database carte ufficiale (back.starwarsunlimited.com: tre gruppi, leader / basi / altre,
 * ognuno con la sua paginazione, un elemento per stampa) e poi accoda sé stesso per la successiva
 * (l'ultima pagina manda anche le notifiche finali). La memoria resta piatta: nessun job tiene più di 3 x SWU_PAGE_LIMIT stampe.
 *
 * Stages / Stadi: originals (standard, then reprint) → variants (variant).
 */
class ImportCardsFromSwuApiJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public const DEFAULT_API_URL = 'https://back.starwarsunlimited.com/api/card-database/cards';

    /** Per group: a page holds up to 3 times this many printings (leaders + bases + other). */
    public const DEFAULT_PAGE_LIMIT = 34;

    public const DEFAULT_SORT = '-set._order';

    public const PHASE_ORIGINALS = 'originals';

    public const PHASE_VARIANTS = 'variants';

    public const PRINTING_STANDARD = 'standard';

    public const PRINTING_REPRINT = 'reprint';

    public const PRINTING_VARIANT = 'variant';

    /** Colori di partenza degli aspetti che mancano (quelli già a DB non si toccano). */
    private const ASPECT_COLORS = [
        'vigilance' => '#4073d4',
        'heroism' => '#ffffff',
        'aggression' => '#d30808',
        'villainy' => '#000000',
        'command' => '#0b992d',
        'cunning' => '#eb9f1c',
    ];

    /** Chiave del lock: contiene il runId dello scan in corso. */
    public const LOCK_KEY = 'cards-import:running';

    /** Il lock scade da solo se uno scan muore senza liberarlo. */
    public const LOCK_SECONDS = 10800;

    /** Avvio del primo scan non ancora concluso: resta finché uno scan arriva in fondo. */
    public const UNFINISHED_KEY = 'cards-import:unfinished-since';

    public const EMAIL_CARDS_LIMIT = 100;

    public const EMAIL_ERRORS_LIMIT = 50;

    // Una pagina (100 carte, fino a 200 immagini) deve stare nei 600 s di timeout (sulla VM da 1 GB una pagina ha impiegato fino a 329 s),
    // e retry_after (DB_QUEUE_RETRY_AFTER, 720 s) maggiore del timeout: altrimenti la coda riassegna il job mentre gira ancora.
    // Il timeout è applicato solo se l'estensione pcntl è installata (Dockerfile).
    public $tries = 3;

    public $backoff = [60, 180];

    public $timeout = 600;

    /** Identifica lo scan: resta uguale su tutte le pagine e su ogni tentativo. */
    public string $runId;

    /** True solo per il job che avvia lo scan (manda il messaggio "Scan avviato..."). */
    public bool $startsRun;

    /** Il default permette ai job messi in coda prima del piano 14 di ripartire come "originals" */
    public string $phase = self::PHASE_ORIGINALS;

    /** Tipo di stampa chiesto all'API; null (job in coda prima del piano 41) = quello di default della fase. */
    public ?string $printing = null;

    public function __construct(public int $page = 1, ?string $runId = null, string $phase = self::PHASE_ORIGINALS, ?string $printing = null)
    {
        $this->phase = $phase;
        $this->printing = $printing;
        $this->startsRun = $runId === null;
        $this->runId = $runId ?? (string) Str::uuid();
    }

    public function printing(): string
    {
        return $this->printing ?? ($this->phase === self::PHASE_VARIANTS ? self::PRINTING_VARIANT : self::PRINTING_STANDARD);
    }

    public function handle(TelegramService $telegram, CardImageDownloader $imageDownloader): void
    {
        $chatId = config('services.telegram.admin_chat_id');

        if (! $this->acquireLock()) {
            Log::warning("Scan {$this->runId}: un altro scan è già in corso, pagina {$this->page} non elaborata");
            if ($this->startsRun) {
                $telegram->sendMessage($chatId, 'Scan già in corso: non ne avvio un altro.');
            }

            return;
        }

        $state = Cache::get($this->stateKey());
        if ($state === null) {
            $progress = $this->startsRun ? $telegram->sendMessage($chatId, 'Scan avviato...') : null;
            $state = [
                // uno scan ripreso dopo un'interruzione riparte dalla data di quello interrotto,
                // così le carte già salvate allora contano ancora come nuove (desideri ed email)
                'started_at' => Cache::rememberForever(self::UNFINISHED_KEY, fn () => now()->startOfSecond()->toIso8601String()),
                'message_id' => $progress?->messageId,
                'processed' => 0,
            ];
            Cache::put($this->stateKey(), $state, now()->addDay());
            if (! $this->startsRun) {
                Log::warning("Scan {$this->runId}: stato perso (cache svuotata?), si riparte dall'avvio del primo scan non concluso, se noto");
            }
        }

        $printing = $this->printing();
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
        // le tre liste hanno la stessa `page` ma un numero di pagine diverso: lo scan dura quanto la più lunga
        $lastPage = max(1, ...array_map(fn (array $group) => (int) ($group['totalPages'] ?? 0), $groups));
        $latestRotation = Expansion::max('rotation') ?? '0';
        $allDocs = array_merge(...array_map(fn (array $group) => $group['docs'] ?? [], $groups));
        // fase originali = standard e ristampe, fase varianti = varianti: le varianti hanno bisogno degli originali già a DB
        $docs = array_values(array_filter($allDocs, fn (array $doc) => (($doc['printingType']['slug'] ?? null) === self::PRINTING_VARIANT) === ($this->phase === self::PHASE_VARIANTS)));

        $telegram->editMessage($chatId, $state['message_id'], "Scan in corso: pagina {$this->page}/{$lastPage} - Fase {$this->phase} ({$printing})");

        $mapper = new SwuCardMapper;
        $processed = 0;
        $changed = 0;
        foreach ($docs as $doc) {
            $result = $this->processCard($doc, $mapper, $latestRotation, $imageDownloader);
            if ($result !== null) {
                $processed++;
                $changed += $result ? 1 : 0;
            }
        }

        Log::info("Scan {$this->runId}: pagina {$this->page}/{$lastPage} - Fase {$this->phase} ({$printing}) elaborata", [
            'carte' => $processed,
            'memoria_picco_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);

        $state['processed'] += $processed;
        $state['changed'] = ($state['changed'] ?? 0) + $changed;
        // per stadio e per pagina (non un totale che cresce): una pagina rielaborata non conta due volte
        $state['expected'][$printing] = array_sum(array_map(fn (array $group) => (int) ($group['totalDocs'] ?? 0), $groups));
        $state['seen'][$printing][$this->page] = count($allDocs);
        Cache::put($this->stateKey(), $state, now()->addDay());

        if ($this->page < $lastPage) {
            $this->dispatchNext($this->page + 1, $this->phase, $printing);

            return;
        }

        // finite le pagine di questo stadio: originali (standard, poi ristampe) e infine varianti
        if ($this->phase === self::PHASE_ORIGINALS) {
            $this->dispatchNext(1, self::PHASE_VARIANTS, self::PRINTING_VARIANT);

            return;
        }

        $this->finish($telegram, $state, $chatId);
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
            "Scan interrotto alla pagina {$this->page}: {$e->getMessage()}. Per riprendere: php artisan cards:scan --page={$this->page}"
        );

        $this->releaseLock();
    }

    /**
     * Imports a single printing. Returns null (after saving a SystemError) if it could not be processed,
     * otherwise whether an already existing card changed name, subtitle, rarity or texts.
     * Importa una stampa. Ritorna null (dopo aver salvato un SystemError) se non si è potuta elaborare,
     * altrimenti se una carta già presente ha cambiato nome, sottotitolo, rarità o testi.
     */
    private function processCard(array $doc, SwuCardMapper $mapper, string $latestRotation, CardImageDownloader $imageDownloader): ?bool
    {
        $data = $mapper->map($doc);
        $cid = $data['cid'];
        $card = null;

        try {
            if (! $cid) {
                throw new \RuntimeException('identificativo (legacyUid o id) mancante nel payload');
            }

            if (! $data['set']['code']) {
                throw new \RuntimeException('set mancante nel payload');
            }

            // Prima l'id nuovo, poi il vecchio cardUid (legacyUid): così le carte già a DB non si duplicano
            $card = $data['swu_id'] ? Card::where('swu_id', $data['swu_id'])->first() : null;
            $card ??= Card::where('cid', $cid)->first();

            // stesso legacyUid ma già legato a un'altra stampa: è una stampa diversa, non la stessa carta
            if ($card && $card->swu_id && $card->swu_id !== $data['swu_id']) {
                $card = null;
                $cid = substr((string) $data['swu_id'], -10);
            }

            $card ??= new Card;
            $isNew = ! $card->exists;

            // l'espansione resta quella che la carta ha già: dal suo codice dipende l'id della carta (mazzi, collezione, desideri)
            $expansionCode = $isNew ? $data['set']['code'] : $card->expansion;
            if ($isNew) {
                $this->createExpansionIfMissing($expansionCode, $data['set'], $latestRotation);
            }

            $variantAttributes = [];
            if ($this->phase === self::PHASE_VARIANTS) {
                $variantAttributes = [
                    'original_card_id' => $this->resolveOriginalCardId($data),
                    'variant_type' => $data['variant_type'],
                    'variant_code' => $data['variant_code'],
                ];
            }

            // firstOrNew + fill (e non updateOrCreate): release_date è la data di inserimento nel sito,
            // si scrive solo quando la carta nasce e non cambia nelle riscansioni successive.
            $card->fill(
                $variantAttributes + ($isNew ? ['cid' => $cid] : []) + [
                    'swu_id' => $data['swu_id'],
                    'expansion' => $expansionCode,
                    'number' => $data['number'],
                    'unique_card' => $data['unique_card'],
                    'name' => $data['name'],
                    'title' => $data['title'],
                    'type' => $data['type'],
                    'rarity' => $data['rarity'],
                    'cost' => $data['cost'],
                    'health' => $data['health'],
                    'power' => $data['power'],
                    'text' => $data['text'],
                    'deploy_text' => $data['deploy_text'],
                    'arena' => $data['arena'],
                    'artist' => $data['artist'] ?? $card->artist,
                    'max_copies' => $data['number'] == 256 && $expansionCode == 'JTL' ? 15 : null,
                ]
            );
            if ($isNew) {
                $card->release_date = Carbon::now()->toDateString();
            }
            $changed = ! $isNew && $this->hasMeaningfulChange($card);
            $card->save();

            $this->syncAspectsAndTraits($card, $data);
            $this->downloadImages($card, $data, $imageDownloader);

            Log::debug("Carta {$cid} ({$card->id}) elaborata");

            return $changed;
        } catch (\Throwable $e) {
            SystemError::create([
                'source' => self::class,
                'message' => 'Errore su carta '.($cid ?? '(senza identificativo)').' ('.($card?->expansion ?? $data['set']['code'] ?? 'Espansione Mancante').'-'.($card?->number ?? $data['number'] ?? 'Numero Mancante').')',
                'stack_trace' => $e->getTraceAsString(),
                'context' => [
                    'error_message' => $e->getMessage(),
                    'error_line' => $e->getLine(),
                    'error_code' => $e->getCode(),
                    'error_file' => $e->getFile(),
                    'raw' => $doc,
                ],
            ]);
            Log::warning("Errore nell'elaborazione della carta {$cid}: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Whether name, subtitle, rarity or texts really changed: null and '', surrounding spaces and empty paragraphs don't count.
     * Se nome, sottotitolo, rarità o testi sono davvero cambiati: null e '', spazi ai bordi e paragrafi vuoti non contano.
     */
    private function hasMeaningfulChange(Card $card): bool
    {
        $normalize = fn ($value) => trim(str_replace('<p></p>', '', (string) $value));

        foreach (['name', 'title', 'rarity', 'text', 'deploy_text'] as $field) {
            if ($card->isDirty($field) && $normalize($card->getOriginal($field)) !== $normalize($card->{$field})) {
                Log::info("Carta {$card->cid}: {$field} cambiato", [
                    'prima' => Str::limit($normalize($card->getOriginal($field)), 120),
                    'dopo' => Str::limit($normalize($card->{$field}), 120),
                ]);

                return true;
            }
        }

        return false;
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

    private function syncAspectsAndTraits(Card $card, array $data): void
    {
        $aspectIds = collect($data['aspects'])
            ->values()
            ->mapWithKeys(function ($aspectData, $index) {
                // firstOrCreate e non updateOrCreate: la nuova API non dà colore né ordine, quelli già a DB non si toccano
                $id = Aspect::firstOrCreate(
                    ['name' => $aspectData['name']],
                    [
                        'color' => self::ASPECT_COLORS[$aspectData['slug'] ?? ''] ?? '#808080',
                        'order' => (Aspect::max('order') ?? 0) + 1,
                        'slug' => Str::slug($aspectData['slug'] ?? $aspectData['name']),
                    ]
                )->id;

                return [$id => ['position' => $index]];
            });

        $card->aspects()->sync($aspectIds);

        $traitNames = collect($data['traits'])->unique()->values();

        $traitNames->each(fn ($name) => CardTrait::firstOrCreate(['name' => $name]));

        $card->traits()->sync($traitNames);
    }

    private function downloadImages(Card $card, array $data, CardImageDownloader $imageDownloader): void
    {
        if ($this->phase === self::PHASE_VARIANTS && ! config('services.swu.variant_images')) {
            return;
        }

        // un lato assente nell'API non è un errore: si salta (e si logga solo a livello debug)
        $sides = array_filter(['front' => $data['front_url'], 'back' => $data['back_url']]);

        foreach ($sides as $side => $url) {
            $column = "{$side}_art_path";

            if ($card->{$column}) {
                continue;
            }

            $path = $imageDownloader->download($url, $card, $side);

            if ($path) {
                $card->update([$column => $path]);
            } else {
                SystemError::create([
                    'source' => CardImageDownloader::class,
                    'message' => "Download immagine {$side} fallito per {$card->cid} ({$card->expansion}-{$card->number} - {$card->name}, {$card->title})",
                    'context' => [
                        'error_message' => "Il download di {$url} non ha restituito un path",
                        'source_url' => $url,
                        'side' => $side,
                    ],
                ]);
            }
        }
    }

    /**
     * Last page: counts new cards and errors from the database, sends the notifications and the final message
     * Ultima pagina: ricava carte nuove ed errori dal database, manda le notifiche e il messaggio finale
     */
    private function finish(TelegramService $telegram, array $state, int|string|null $chatId): void
    {
        $since = Carbon::parse($state['started_at']);
        $newCount = Card::where('created_at', '>=', $since)->count();
        $errorCount = $this->runErrors($since)->count();

        // le carte nuove entrano nei desideri di chi l'ha chiesto (prima delle mail, così il link dalla mail trova la lista aggiornata)
        app(WishlistFiller::class)->addNewCards($since);

        $this->sendNotifications($since, $newCount, $errorCount);

        // si cancella il messaggio di avanzamento così il messaggio finale arriva come notifica
        $telegram->deleteMessage($chatId, $state['message_id']);
        $summary = "Scan completato: {$state['processed']} carte elaborate, {$newCount} nuove, {$errorCount} problemi.";
        if ($state['processed'] === 0) {
            $summary .= ' Attenzione: nessuna carta ricevuta dall\'API, controlla log e parametri (SWU_API_URL, SWU_PAGE_LIMIT).';
        }
        $changed = (int) ($state['changed'] ?? 0);
        if ($changed > 0) {
            $summary .= " {$changed} carte già presenti hanno cambiato nome, rarità o testi.";
        }
        $expected = array_sum(array_map('intval', $state['expected'] ?? []));
        $seen = array_sum(array_map(fn ($pages) => array_sum($pages), $state['seen'] ?? []));
        if ($expected !== $seen) {
            $summary .= " Attenzione: ricevute {$seen} stampe su {$expected} dichiarate dall'API, qualche carta potrebbe mancare.";
        }
        $telegram->sendMessage($chatId, $summary);
        Log::info("Scan {$this->runId}: {$summary}");

        Cache::forget($this->stateKey());
        Cache::forget(self::UNFINISHED_KEY);
        $this->releaseLock();
    }

    private function sendNotifications(Carbon $since, int $newCount, int $errorCount): void
    {
        if ($newCount > 0) {
            // L'elenco è limitato: al primo import (migliaia di carte) una mail con tutte le carte
            // sarebbe enorme e il job che la prepara rischierebbe lo stesso errore di memoria.
            // Ordine: data di inserimento nel sito (release_date) crescente, poi data legale dell'espansione
            // decrescente, poi codice espansione, poi l'ordine di default di CardBuilder. Così al primo import
            // (tutte le carte con la stessa release_date) le espansioni non si mescolano.
            $cards = Card::where('created_at', '>=', $since)
                ->orderBy('cards.release_date')
                ->orderByRaw('(SELECT e.legal_date FROM expansions e WHERE e.expansion = cards.expansion) DESC')
                ->orderBy('cards.expansion')
                ->withDefaultOrder()
                ->limit(self::EMAIL_CARDS_LIMIT)
                ->get();

            User::query()->chunkById(100, function ($users) use ($cards, $newCount) {
                foreach ($users as $user) {
                    Mail::to($user)->queue(new NewCardsEmail($cards, $newCount));
                }
            });
        }

        if ($errorCount > 0) {
            $errors = $this->runErrors($since)->latest('id')->limit(self::EMAIL_ERRORS_LIMIT)->get();

            // whereHas e non User::role('admin'): quest'ultimo lancia RoleDoesNotExist se il ruolo non esiste
            User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
                ->each(fn ($admin) => Mail::to($admin)->queue(new AdminScanReportEmail($errors, $errorCount)));
        }
    }

    /** @return Builder<SystemError> */
    private function runErrors(Carbon $since): Builder
    {
        return SystemError::where('created_at', '>=', $since)
            ->whereIn('source', [self::class, CardImageDownloader::class]);
    }

    /**
     * Queues the next page only once per scan, phase and page: Cache::add is atomic, so if the same page is
     * processed twice (job released by the queue while still running) only one chain goes on
     * Accoda la pagina successiva una sola volta per scan, fase e pagina: Cache::add è atomica, quindi se la stessa
     * pagina viene elaborata due volte (job riassegnato dalla coda mentre girava ancora) la catena resta una sola
     */
    private function dispatchNext(int $page, string $phase, string $printing): void
    {
        if (! Cache::add("cards-import:{$this->runId}:next:{$phase}:{$printing}:{$page}", true, now()->addDay())) {
            Log::warning("Scan {$this->runId}: pagina {$page} (fase {$phase}, {$printing}) già accodata da un altro job, non la accodo di nuovo");

            return;
        }

        self::dispatch($page, $this->runId, $phase, $printing);
    }

    private function stateKey(): string
    {
        return "cards-import:{$this->runId}";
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

    /**
     * Finds the original card a variant belongs to: the default printing of the same card first, then the card UID
     * Trova la carta originale di una variante: prima la stampa predefinita della stessa carta, poi l'UID della carta
     */
    private function resolveOriginalCardId(array $data): string
    {
        foreach ($data['original_uids'] as $originalCid) {
            $originalId = Card::where('cid', $originalCid)->whereNull('original_card_id')->value('id');

            if ($originalId) {
                return $originalId;
            }
        }

        $tried = implode(', ', $data['original_uids']) ?: '(nessuno)';

        throw new \RuntimeException("Carta originale non trovata (UID cercati: {$tried}): gli originali sono stati importati?");
    }
}
