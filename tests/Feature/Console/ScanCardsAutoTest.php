<?php

use App\Jobs\ImportCardsFromSwuApiJob;
use App\Services\CardScanRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

// `cards:scan --auto` (scheduler, ogni giorno a mezzanotte): lunedì sempre, gli altri giorni solo se l'ultimo scan ha salvato carte.

beforeEach(fn () => Queue::fake());

it('il lunedì lancia lo scan anche senza novità', function () {
    $this->travelTo(now()->next('Monday'));
    Cache::put(CardScanRun::LAST_PROCESSED_KEY, 0);

    $this->artisan('cards:scan --auto')->assertSuccessful();

    Queue::assertPushed(ImportCardsFromSwuApiJob::class);
});

it('negli altri giorni parte solo se l\'ultimo scan ha salvato carte', function () {
    $this->travelTo(now()->next('Wednesday'));

    Cache::put(CardScanRun::LAST_PROCESSED_KEY, 3);
    $this->artisan('cards:scan --auto')->assertSuccessful();
    Queue::assertPushed(ImportCardsFromSwuApiJob::class, 1);
});

it('negli altri giorni non parte se l\'ultimo scan non ha trovato novità o la cache è vuota', function () {
    $this->travelTo(now()->next('Wednesday'));

    Cache::put(CardScanRun::LAST_PROCESSED_KEY, 0);
    $this->artisan('cards:scan --auto')->assertSuccessful();

    Cache::forget(CardScanRun::LAST_PROCESSED_KEY);
    $this->artisan('cards:scan --auto')->assertSuccessful();

    Queue::assertNothingPushed();
});

it('salta se uno scan è ancora in corso, anche il lunedì', function () {
    $this->travelTo(now()->next('Monday'));
    Cache::put(ImportCardsFromSwuApiJob::LOCK_KEY, 'run-in-corso', 60);

    $this->artisan('cards:scan --auto')->assertSuccessful();

    Queue::assertNothingPushed();
});

it('senza --auto lancia sempre lo scan', function () {
    $this->travelTo(now()->next('Wednesday'));
    Cache::put(CardScanRun::LAST_PROCESSED_KEY, 0);

    $this->artisan('cards:scan')->assertSuccessful();

    Queue::assertPushed(ImportCardsFromSwuApiJob::class);
});
