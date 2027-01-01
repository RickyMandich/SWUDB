<?php

namespace App\Jobs;

use App\Services\Cardmarket\CardmarketPriceUpdater;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Aggiornamento prezzi chiesto dalla pagina admin / price refresh asked from the admin page */
class UpdateCardPricesJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    // i nomi inglesi sono centinaia di pagine: oltre questo tempo il job salva e ne accoda un altro
    public const NAMES_SECONDS = 360;

    public $tries = 1;

    // DB_QUEUE_RETRY_AFTER (720 s) deve restare maggiore
    public $timeout = 600;

    public $uniqueFor = 900;

    public function __construct(public bool $rematch = false) {}

    public function handle(CardmarketPriceUpdater $updater): void
    {
        $status = $updater->update($this->rematch, self::NAMES_SECONDS);

        if ($status['pending']) {
            self::dispatch($this->rematch);
        }
    }
}
