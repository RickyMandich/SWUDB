<?php

use App\Services\CardThumbnails;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config(['services.telegram.bot_token' => 'token', 'services.telegram.admin_chat_id' => '1', 'services.telegram.message_prefix' => '']);
    Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 7]])]);
});

function fakeCardImage(string $path): void
{
    ob_start();
    imagepng(imagecreatetruecolor(20, 30));
    Storage::disk('public')->put($path, ob_get_clean());
}

test('logga ogni immagine con la percentuale e manda avvio e riepilogo', function () {
    fakeCardImage('cards/SOR/1-front.png');
    fakeCardImage('cards/SHD/2-front.png');
    Log::spy();

    $this->artisan('cards:thumbnails')->assertSuccessful();

    Log::shouldHaveReceived('info')->with('Miniatura 1/2 (50%): cards/SHD/2-front.png')->once();
    Log::shouldHaveReceived('info')->with('Miniatura 2/2 (100%): cards/SOR/1-front.png')->once();
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'sendMessage') && $r['text'] === 'Miniature: 2 da creare...');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'sendMessage') && $r['text'] === 'Miniature create: 2, errori: 0');
});

test('il messaggio si aggiorna con espansione e percentuale dopo l\'intervallo', function () {
    fakeCardImage('cards/SOR/1-front.png');
    fakeCardImage('cards/SOR/2-front.png');
    // ogni immagine "dura" 11 secondi
    $this->app->instance(CardThumbnails::class, new class extends CardThumbnails
    {
        public function generate(string $original, bool $force = false): bool
        {
            test()->travel(11)->seconds();

            return true;
        }
    });

    $this->artisan('cards:thumbnails')->assertSuccessful();

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'editMessageText')
        && str_contains($r['text'], '50% (1/2)') && str_contains($r['text'], 'Espansione SOR (1 di 1): 1/2'));
});

test('senza miniature da creare non manda messaggi', function () {
    $this->artisan('cards:thumbnails')->assertSuccessful();

    Http::assertNothingSent();
});
