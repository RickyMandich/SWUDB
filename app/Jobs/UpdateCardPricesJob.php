<?php

namespace App\Jobs;

use App\Services\Cardmarket\CardmarketPriceUpdater;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Aggiornamento prezzi chiesto dalla pagina admin / price refresh asked from the admin page */
class UpdateCardPricesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public $tries = 1;

    // DB_QUEUE_RETRY_AFTER (720 s) deve restare maggiore
    public $timeout = 600;

    public $uniqueFor = 900;

    public function __construct(public bool $rematch = false) {}

    public function handle(CardmarketPriceUpdater $updater): void
    {
        $updater->update($this->rematch);
    }
}
