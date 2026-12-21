<?php

namespace App\Services;

use App\Jobs\ImportCardJob;
use App\Jobs\ImportCardsFromSwuApiJob;
use App\Jobs\QueueWaitingVariantsJob;
use App\Mail\AdminScanReportEmail;
use App\Mail\NewCardsEmail;
use App\Models\Card;
use App\Models\SystemError;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Shared state of one card scan: the page jobs, card jobs and image jobs run on several workers at once,
 * so counters live in the cache with atomic increments. Also decides when the scan is over.
 * Stato condiviso di uno scan: i job pagina, carta e immagine girano su più worker insieme, quindi i contatori
 * stanno in cache con incrementi atomici. Decide anche quando lo scan è finito.
 *
 * Flow / Flusso: pages → card jobs (variants whose original is not in the DB yet wait in a list) →
 * when all pages and card jobs are done, the waiting variants are queued → when those are done too, finish().
 */
class CardScanRun
{
    /** Carte salvate (nuove o cambiate) dall'ultimo scan concluso; senza la chiave (cache svuotata) lo scan parte solo il lunedì */
    public const LAST_PROCESSED_KEY = 'cards-import:last-processed';

    public function __construct(public readonly string $runId) {}

    public function key(string $suffix): string
    {
        return "cards-import:{$this->runId}:{$suffix}";
    }

    public function increment(string $counter, int $by = 1): int
    {
        Cache::add($this->key("n:{$counter}"), 0, now()->addDay());

        return (int) Cache::increment($this->key("n:{$counter}"), $by);
    }

    public function count(string $counter): int
    {
        return (int) Cache::get($this->key("n:{$counter}"), 0);
    }

    public function state(): ?array
    {
        return Cache::get($this->key('state'));
    }

    public function putState(array $state): void
    {
        Cache::put($this->key('state'), $state, now()->addDay());
    }

    /**
     * Variants whose original card is not in the DB yet: queued when the originals are done. One cache key per page:
     * no shared list to read and rewrite (that cost grew with every page and the lock made parallel pages time out),
     * and a page processed twice overwrites its own entry instead of duplicating it.
     * Varianti in attesa dell'originale, accodate quando gli originali sono finiti. Una chiave di cache per pagina:
     * niente lista condivisa da rileggere e riscrivere (il costo cresceva a ogni pagina e il lock mandava in timeout
     * le pagine in parallelo), e una pagina rielaborata sovrascrive la propria voce invece di duplicarla.
     */
    public function addWaiting(int $page, array $cards): void
    {
        $previous = count(Cache::get($this->waitingKey($page), []));

        if ($cards === []) {
            if ($previous > 0) {
                Cache::forget($this->waitingKey($page));
                $this->increment('waiting', -$previous);
            }

            return;
        }

        Cache::put($this->waitingKey($page), $cards, now()->addDay());
        $this->increment('waiting', count($cards) - $previous);
    }

    private function waitingKey(int $page): string
    {
        return $this->key("waiting:{$page}");
    }

    /** @return list<int> pages that still have waiting variants */
    private function pagesWithWaiting(int $totalPages): array
    {
        return array_values(array_filter(range(1, max(1, $totalPages)), fn (int $page) => Cache::has($this->waitingKey($page))));
    }

    /**
     * Queues the card jobs of the variants that waited on one page (and forgets them). Called by QueueWaitingVariantsJob:
     * one small job per page, instead of one job queueing thousands of cards (it took minutes and hit the job timeout).
     * Accoda i job carta delle varianti rimaste in attesa su una pagina (e le dimentica). Lo chiama QueueWaitingVariantsJob:
     * un job piccolo per pagina, invece di un job che ne accoda migliaia (ci metteva minuti e superava il timeout).
     */
    public function queueWaitingPage(int $page): int
    {
        $cards = Cache::pull($this->waitingKey($page), []);

        // il contatore sale PRIMA di accodare: così lo scan non può risultare finito mentre i job sono ancora in coda
        $this->increment('pending', count($cards));

        foreach ($cards as $data) {
            ImportCardJob::dispatch($this->runId, $data);
        }

        return count($cards);
    }

    /** Seconds between two edits of the Telegram progress message: far below Telegram's limit (about 1 message per second per chat) */
    public const PROGRESS_INTERVAL_SECONDS = 10;

    /**
     * Updates the Telegram progress message, at most once every PROGRESS_INTERVAL_SECONDS whatever the number of jobs
     * (page, card and image jobs all call this: the throttle is one shared cache key, so Telegram sees one edit at a time).
     * The text always changes (elapsed time), so Telegram never answers "message is not modified".
     * Aggiorna il messaggio di avanzamento su Telegram, al massimo una volta ogni PROGRESS_INTERVAL_SECONDS qualunque sia
     * il numero di job (pagina, carta e immagine lo chiamano tutti: il limite è una sola chiave in cache condivisa).
     * Il testo cambia sempre (tempo trascorso), così Telegram non risponde mai "message is not modified".
     */
    public function reportProgress(): void
    {
        $state = $this->state();

        if (! $state || empty($state['message_id'])) {
            return;
        }

        if (! Cache::add($this->key('progress-throttle'), true, now()->addSeconds(self::PROGRESS_INTERVAL_SECONDS))) {
            return;
        }

        $result = app(TelegramService::class)->editMessage(config('services.telegram.admin_chat_id'), $state['message_id'], $this->progressText($state));

        // errore (limite di richieste, rete...): si smette di provare per un minuto invece di insistere
        if (! $result->successful) {
            Cache::put($this->key('progress-throttle'), true, now()->addMinute());
        }
    }

    private function progressText(array $state): string
    {
        $totalPages = (int) ($state['total_pages'] ?? 0);
        $pagesDone = $this->count('pages_done');
        $pending = max(0, $this->count('pending'));
        $waiting = $this->count('waiting');

        if ($totalPages === 0 || $pagesDone < $totalPages) {
            $phase = 'Scarico le pagine';
        } elseif (Cache::has($this->key('variants-stage'))) {
            $phase = 'Salvo le varianti rimaste in attesa dell\'originale';
        } else {
            $phase = 'Salvo le carte';
        }

        $elapsed = max(0, now()->diffInSeconds(Carbon::parse($state['run_started_at'] ?? $state['started_at']), true));
        $lines = [
            sprintf('Scan in corso da %d:%02d', intdiv((int) $elapsed, 60), (int) $elapsed % 60),
            $phase,
            "Pagine: {$pagesDone}/{$totalPages}",
            "Carte: {$this->count('processed')} salvate, {$this->count('unchanged')} invariate",
            "Da salvare: {$pending}".($waiting > 0 && ! Cache::has($this->key('variants-stage')) ? " (varianti in attesa dell'originale: {$waiting})" : ''),
        ];

        if ($queued = $this->queuedJobs()) {
            $lines[] = "Job in coda: {$queued}";
        }

        return implode("\n", $lines);
    }

    /** Jobs still waiting in the scan queue (pages, cards, images): shows the scan is still working. Null if not countable */
    private function queuedJobs(): ?int
    {
        if (config('queue.default') !== 'database') {
            return null;
        }

        try {
            return DB::table(config('queue.connections.database.table', 'jobs'))->where('queue', ImportCardsFromSwuApiJob::QUEUE)->count();
        } catch (\Throwable) {
            return null;
        }
    }

    /** A card job is over (saved or failed): maybe the scan is over too / un job carta è finito */
    public function cardFinished(): void
    {
        $this->increment('pending', -1);
        $this->advance();
    }

    public function advance(): void
    {
        $state = $this->state();

        if (! $state || $this->count('pages_done') < ($state['total_pages'] ?? PHP_INT_MAX) || $this->count('pending') > 0) {
            return;
        }

        if (Cache::add($this->key('variants-stage'), true, now()->addDay())) {
            $pages = $this->pagesWithWaiting((int) ($state['total_pages'] ?? 0));

            if ($pages !== []) {
                // un job per pagina: `pending` li conta (ognuno chiama cardFinished a fine lavoro), così lo scan non si chiude prima
                $this->increment('pending', count($pages));
                Log::info("Scan {$this->runId}: originali finite, accodo le varianti in attesa di ".count($pages).' pagine');

                foreach ($pages as $page) {
                    QueueWaitingVariantsJob::dispatch($this->runId, $page);
                }

                return;
            }
        }

        if (Cache::add($this->key('finished'), true, now()->addDay())) {
            $this->finish($state);
        }
    }

    /**
     * Counts new cards and errors from the database, sends the notifications and the final message
     * Ricava carte nuove ed errori dal database, manda le notifiche e il messaggio finale
     */
    private function finish(array $state): void
    {
        $telegram = app(TelegramService::class);
        $chatId = config('services.telegram.admin_chat_id');

        $since = Carbon::parse($state['started_at']);
        $newCount = Card::where('created_at', '>=', $since)->count();
        $errorCount = $this->errors($since)->count();

        // le carte nuove entrano nei desideri di chi l'ha chiesto (prima delle mail, così il link dalla mail trova la lista aggiornata)
        app(WishlistFiller::class)->addNewCards($since);

        $this->sendNotifications($since, $newCount, $errorCount);

        // si cancella il messaggio di avanzamento così il messaggio finale arriva come notifica
        $telegram->deleteMessage($chatId, $state['message_id']);

        $processed = $this->count('processed');
        $unchanged = $this->count('unchanged');
        $summary = "Scan completato: {$processed} carte salvate, {$unchanged} invariate, {$newCount} nuove, {$errorCount} problemi.";
        if ($processed + $unchanged === 0) {
            $summary .= ' Attenzione: nessuna carta ricevuta dall\'API, controlla log e parametri (SWU_API_URL, SWU_PAGE_LIMIT).';
        }
        $changed = $this->count('changed');
        if ($changed > 0) {
            $summary .= " {$changed} carte già presenti hanno cambiato nome, rarità o testi.";
        }

        $seen = 0;
        for ($page = 1; $page <= ($state['total_pages'] ?? 1); $page++) {
            $seen += (int) Cache::get($this->key("seen:{$page}"), 0);
        }
        $expected = (int) ($state['expected'] ?? 0);
        if ($expected !== $seen) {
            $summary .= " Attenzione: ricevute {$seen} stampe su {$expected} dichiarate dall'API, qualche carta potrebbe mancare.";
        }

        $telegram->sendMessage($chatId, $summary);
        Log::info("Scan {$this->runId}: {$summary}");

        // lo scheduler giornaliero (`cards:scan --auto`) rilancia lo scan solo se l'ultimo ha salvato carte nuove o cambiate
        Cache::forever(self::LAST_PROCESSED_KEY, $processed);

        Cache::forget($this->key('state'));
        Cache::forget(ImportCardsFromSwuApiJob::UNFINISHED_KEY);
        if (Cache::get(ImportCardsFromSwuApiJob::LOCK_KEY) === $this->runId) {
            Cache::forget(ImportCardsFromSwuApiJob::LOCK_KEY);
        }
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
                ->limit(ImportCardsFromSwuApiJob::EMAIL_CARDS_LIMIT)
                ->get();

            User::query()->chunkById(100, function ($users) use ($cards, $newCount) {
                foreach ($users as $user) {
                    Mail::to($user)->queue(new NewCardsEmail($cards, $newCount));
                }
            });
        }

        if ($errorCount > 0) {
            $errors = $this->errors($since)->latest('id')->limit(ImportCardsFromSwuApiJob::EMAIL_ERRORS_LIMIT)->get();

            // whereHas e non User::role('admin'): quest'ultimo lancia RoleDoesNotExist se il ruolo non esiste
            User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
                ->each(fn ($admin) => Mail::to($admin)->queue(new AdminScanReportEmail($errors, $errorCount)));
        }
    }

    /** @return Builder<SystemError> */
    private function errors(Carbon $since): Builder
    {
        return SystemError::where('created_at', '>=', $since)
            ->whereIn('source', [ImportCardsFromSwuApiJob::class, ImportCardJob::class, CardImageDownloader::class]);
    }
}
