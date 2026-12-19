<?php

use App\Services\CardScanRun;
use Illuminate\Support\Facades\Http;

// Piano 45: il messaggio di avanzamento su Telegram si aggiorna a intervalli, non a ogni job.

function progressRun(): CardScanRun
{
    config(['services.telegram.bot_token' => 'token', 'services.telegram.admin_chat_id' => '123']);
    $run = new CardScanRun('run-test');
    $run->putState(['started_at' => now()->toIso8601String(), 'run_started_at' => now()->toIso8601String(), 'message_id' => 55, 'total_pages' => 10]);

    return $run;
}

it('modifica il messaggio al massimo una volta ogni intervallo, qualunque sia il numero di job', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 55]])]);
    $run = progressRun();

    foreach (range(1, 500) as $i) {
        $run->reportProgress(); // 500 job che finiscono insieme
    }

    Http::assertSentCount(1);

    $this->travel(CardScanRun::PROGRESS_INTERVAL_SECONDS + 1)->seconds();
    $run->reportProgress();

    Http::assertSentCount(2);
});

it('il testo dice la fase, le pagine e le carte rimaste, e cambia a ogni aggiornamento', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 55]])]);
    $run = progressRun();
    $run->increment('pages_done', 10); // pagine finite: ora si salvano le carte
    $run->increment('pending', 40);
    $run->increment('processed', 120);
    $run->increment('unchanged', 3000);

    $run->reportProgress();
    $this->travel(15)->seconds();
    $run->reportProgress();

    $texts = Http::recorded()->map(fn ($pair) => $pair[0]['text'])->all();
    expect($texts[0])->toContain('Salvo le carte')->toContain('Pagine: 10/10')->toContain('120 salvate')->toContain('Da salvare: 40')
        ->and($texts[1])->not->toBe($texts[0]); // il tempo trascorso cambia: Telegram non risponde "message is not modified"
});

it('dopo un errore di Telegram aspetta un minuto prima di riprovare', function () {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Too Many Requests'], 429)]);
    $run = progressRun();

    $run->reportProgress();
    $this->travel(30)->seconds();
    $run->reportProgress();

    Http::assertSentCount(1);

    $this->travel(40)->seconds();
    $run->reportProgress();

    Http::assertSentCount(2);
});

it('senza messaggio di avanzamento non fa richieste', function () {
    Http::fake();
    $run = new CardScanRun('senza-messaggio');
    $run->putState(['started_at' => now()->toIso8601String(), 'message_id' => null]);

    $run->reportProgress();

    Http::assertNothingSent();
});
