<?php

namespace App\Services;

use App\Jobs\ImportCardJob;
use App\Jobs\ImportCardsFromSwuApiJob;
use App\Mail\AdminScanReportEmail;
use App\Mail\NewCardsEmail;
use App\Models\Card;
use App\Models\SystemError;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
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

    /** Variants whose original card is not in the DB yet: queued when the originals are done / varianti in attesa dell'originale */
    public function addWaiting(array $cards): void
    {
        if ($cards === []) {
            return;
        }

        Cache::lock($this->key('waiting-lock'), 30)->block(30, function () use ($cards) {
            Cache::put($this->key('waiting'), array_merge(Cache::get($this->key('waiting'), []), $cards), now()->addDay());
        });
    }

    private function takeWaiting(): array
    {
        return Cache::lock($this->key('waiting-lock'), 30)->block(30, function () {
            $waiting = Cache::get($this->key('waiting'), []);
            Cache::forget($this->key('waiting'));

            return $waiting;
        });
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
            $waiting = $this->takeWaiting();

            if ($waiting !== []) {
                $this->increment('pending', count($waiting));
                Log::info("Scan {$this->runId}: originali finite, accodo ".count($waiting).' varianti in attesa');

                foreach ($waiting as $data) {
                    ImportCardJob::dispatch($this->runId, $data);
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
