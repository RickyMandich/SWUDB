<?php

namespace App\Console\Commands;

use App\Jobs\ImportCardsFromSwuApiJob;
use App\Services\CardScanRun;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ScanCards extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cards:scan {--auto : Chiamata dello scheduler: parte il lunedì, negli altri giorni solo se l\'ultimo scan ha salvato carte}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan cards from StarWarsUnlimited API (queue "scan"; unchanged cards are skipped)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('auto') && ! $this->shouldRunToday()) {
            $this->info('Scan automatico saltato (non è lunedì e l\'ultimo scan non ha trovato novità, oppure è ancora in corso).');

            return self::SUCCESS;
        }

        ImportCardsFromSwuApiJob::dispatch();
        $this->info('Cards scan queued (queue: '.ImportCardsFromSwuApiJob::QUEUE.').');

        return self::SUCCESS;
    }

    private function shouldRunToday(): bool
    {
        if (Cache::has(ImportCardsFromSwuApiJob::LOCK_KEY)) {
            return false; // uno scan è ancora in corso: si riprova domani
        }

        return now()->isMonday() || (int) Cache::get(CardScanRun::LAST_PROCESSED_KEY, 0) > 0;
    }
}
