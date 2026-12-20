<?php

namespace App\Jobs;

use App\Models\SystemError;
use App\Services\CardScanRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Queues the card jobs of the variants that waited for their original on one page of the scan.
 * One job per page keeps each one short: a single job queueing thousands of cards exceeded the job timeout and froze the scan.
 * Accoda i job carta delle varianti che su una pagina dello scan aspettavano l'originale.
 * Un job per pagina li tiene brevi: un solo job che ne accodava migliaia superava il timeout e bloccava lo scan.
 */
class QueueWaitingVariantsJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public $tries = 1;

    public $timeout = 120;

    public function __construct(public string $runId, public int $page)
    {
        $this->onQueue(ImportCardsFromSwuApiJob::QUEUE);
    }

    public function handle(): void
    {
        $run = new CardScanRun($this->runId);
        $queued = $run->queueWaitingPage($this->page);

        Log::debug("Scan {$this->runId}: pagina {$this->page}, accodate {$queued} varianti in attesa");

        $run->cardFinished();
        $run->reportProgress();
    }

    /** If the job dies (timeout, memory) the scan must not stay open forever: the page is reported and counted as finished */
    public function failed(\Throwable $e): void
    {
        SystemError::create([
            'source' => self::class,
            'message' => "Varianti in attesa non accodate per la pagina {$this->page}",
            'stack_trace' => $e->getTraceAsString(),
            'context' => ['error_message' => $e->getMessage(), 'page' => $this->page, 'run_id' => $this->runId],
        ]);

        (new CardScanRun($this->runId))->cardFinished();
    }
}
