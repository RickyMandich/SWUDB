<?php

use App\Jobs\ImportCardJob;
use App\Jobs\QueueWaitingVariantsJob;
use App\Services\CardScanRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

// Varianti in attesa dell'originale: una chiave di cache per pagina, senza lista condivisa né lock.

function waitingRun(int $totalPages = 3): CardScanRun
{
    config(['services.telegram.bot_token' => 'token', 'services.telegram.admin_chat_id' => '123']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 55]])]);
    $run = new CardScanRun('run-waiting');
    $run->putState(['started_at' => now()->toIso8601String(), 'run_started_at' => now()->toIso8601String(), 'message_id' => 55, 'total_pages' => $totalPages]);

    return $run;
}

/** Esegue a mano i job pagina accodati (con Queue::fake non girano da soli) */
function runWaitingJobs(): void
{
    Queue::pushed(QueueWaitingVariantsJob::class)->each(fn (QueueWaitingVariantsJob $job) => $job->handle());
}

it('a fine pagine accoda un job leggero per ogni pagina con varianti in attesa, non una carta alla volta', function () {
    Queue::fake();
    $run = waitingRun();
    $run->addWaiting(1, [['cid' => 'a'], ['cid' => 'b']]);
    $run->addWaiting(3, [['cid' => 'c']]);
    $run->increment('pages_done', 3);

    $run->advance();

    Queue::assertPushed(QueueWaitingVariantsJob::class, 2);
    Queue::assertNotPushed(ImportCardJob::class); // le carte le accoda ogni job pagina, non advance()
    expect($run->count('pending'))->toBe(2)
        ->and(Cache::has($run->key('finished')))->toBeFalse();
});

it('ogni job pagina accoda le carte della sua pagina e le conta tra quelle da salvare', function () {
    Queue::fake();
    $run = waitingRun();
    $run->addWaiting(1, [['cid' => 'a'], ['cid' => 'b']]);
    $run->addWaiting(3, [['cid' => 'c']]);
    $run->increment('pages_done', 3);
    $run->advance();

    runWaitingJobs();

    Queue::assertPushed(ImportCardJob::class, 3);
    expect($run->count('pending'))->toBe(3) // 2 job pagina contati all'inizio, +3 carte, -2 job pagina finiti
        ->and(Cache::has($run->key('waiting:1')))->toBeFalse() // la lista viene consumata
        ->and(Cache::has($run->key('finished')))->toBeFalse(); // le carte non sono ancora finite
});

it('se un job pagina muore lo scan non resta aperto per sempre', function () {
    Queue::fake();
    $run = waitingRun();
    $run->addWaiting(2, [['cid' => 'a']]);
    $run->increment('pages_done', 3);
    $run->advance();

    Queue::pushed(QueueWaitingVariantsJob::class)->first()->failed(new RuntimeException('timeout'));

    expect($run->count('pending'))->toBe(0)
        ->and(Cache::has($run->key('finished')))->toBeTrue()
        ->and(\App\Models\SystemError::where('source', QueueWaitingVariantsJob::class)->count())->toBe(1);
});

it('rielaborare la stessa pagina non duplica le varianti né il contatore', function () {
    Queue::fake();
    $run = waitingRun();

    $run->addWaiting(2, [['cid' => 'a'], ['cid' => 'b']]);
    $run->addWaiting(2, [['cid' => 'a'], ['cid' => 'b']]); // retry della pagina

    expect($run->count('waiting'))->toBe(2);

    $run->increment('pages_done', 3);
    $run->advance();
    runWaitingJobs();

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
    Queue::assertNotPushed(QueueWaitingVariantsJob::class);
    expect(Cache::has($run->key('finished')))->toBeTrue() // niente da accodare: lo scan si chiude
        ->and(Cache::get(CardScanRun::LAST_PROCESSED_KEY))->toBe(0); // e ricorda quante carte ha salvato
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
