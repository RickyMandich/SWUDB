<?php

use App\Jobs\ImportCardJob;
use App\Services\CardScanRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

// Varianti in attesa dell'originale: una chiave di cache per pagina, senza lista condivisa né lock.

function waitingRun(int $totalPages = 3): CardScanRun
{
    $run = new CardScanRun('run-waiting');
    $run->putState(['started_at' => now()->toIso8601String(), 'run_started_at' => now()->toIso8601String(), 'total_pages' => $totalPages]);

    return $run;
}

it('accoda le varianti in attesa di tutte le pagine quando pagine e carte sono finite', function () {
    Queue::fake();
    $run = waitingRun();
    $run->addWaiting(1, [['cid' => 'a'], ['cid' => 'b']]);
    $run->addWaiting(3, [['cid' => 'c']]);
    $run->increment('pages_done', 3);

    $run->advance();

    Queue::assertPushed(ImportCardJob::class, 3);
    expect($run->count('pending'))->toBe(3)
        ->and(Cache::has($run->key('finished')))->toBeFalse() // i job carta non sono ancora finiti
        ->and(Cache::has($run->key('waiting:1')))->toBeFalse(); // la lista viene consumata
});

it('rielaborare la stessa pagina non duplica le varianti né il contatore', function () {
    Queue::fake();
    $run = waitingRun();

    $run->addWaiting(2, [['cid' => 'a'], ['cid' => 'b']]);
    $run->addWaiting(2, [['cid' => 'a'], ['cid' => 'b']]); // retry della pagina

    expect($run->count('waiting'))->toBe(2);

    $run->increment('pages_done', 3);
    $run->advance();

    Queue::assertPushed(ImportCardJob::class, 2);
});

it('una pagina rielaborata senza più attese (originali arrivati nel frattempo) toglie le sue varianti', function () {
    Queue::fake();
    $run = waitingRun();

    $run->addWaiting(1, [['cid' => 'a']]);
    $run->addWaiting(1, []);

    expect($run->count('waiting'))->toBe(0);

    $run->increment('pages_done', 3);
    $run->advance();

    Queue::assertNotPushed(ImportCardJob::class);
});

it('non accoda nulla finché ci sono pagine o carte da finire', function () {
    Queue::fake();
    $run = waitingRun();
    $run->addWaiting(1, [['cid' => 'a']]);
    $run->increment('pages_done', 2); // ne manca una

    $run->advance();

    Queue::assertNothingPushed();

    $run->increment('pages_done');
    $run->increment('pending'); // una carta ancora da salvare

    $run->advance();

    Queue::assertNothingPushed();
});
