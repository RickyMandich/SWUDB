<?php

use App\Jobs\ImportCardsFromSwuApiJob;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    config([
        'services.telegram.bot_token' => 'TOKEN',
        'services.telegram.webhook_secret' => 'segreto',
        'services.telegram.admin_chat_id' => '100',
        'services.telegram.message_prefix' => '',
    ]);

    // nessun messaggio vero: ogni invio riceve un id progressivo, l'album un id per foto
    $id = 0;
    Http::fake(['api.telegram.org/*' => function (Request $request) use (&$id) {
        if (str_ends_with($request->url(), '/sendMediaGroup')) {
            $result = array_map(function () use (&$id) {
                return ['message_id' => ++$id];
            }, $request['media']);

            return Http::response(['ok' => true, 'result' => $result]);
        }

        return Http::response(['ok' => true, 'result' => ['message_id' => ++$id]]);
    }]);
});

function webhook(array $update, ?string $secret = 'segreto')
{
    return test()->postJson(route('telegram.webhook'), $update, $secret === null ? [] : ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
}

function textMessage(string $text, int $chatId = 200): array
{
    return ['message' => ['text' => $text, 'chat' => ['id' => $chatId]]];
}

function buttonPress(string $data, int $chatId = 200): array
{
    return ['callback_query' => ['id' => 'cb1', 'data' => $data, 'message' => ['chat' => ['id' => $chatId]]]];
}

/** @return array<int, array{string, array}> chiamate a Telegram come [metodo, payload] */
function telegramCalls(): array
{
    return Http::recorded()
        ->map(fn (array $pair) => [basename($pair[0]->url()), $pair[0]->data()])
        ->all();
}

function lukeCards(int $count): void
{
    foreach (range(1, $count) as $i) {
        makeCard(['name' => "Luke {$i}", 'front_art_path' => "cards/SOR/{$i}-front.png"]);
    }
}

test('the webhook refuses a missing or wrong secret', function () {
    webhook(textMessage('/search luke'), null)->assertForbidden();
    webhook(textMessage('/search luke'), 'sbagliato')->assertForbidden();

    Http::assertNothingSent();
});

test('scan is refused outside the admin chat', function () {
    Queue::fake();

    webhook(textMessage('/scan', 200))->assertNoContent();

    Queue::assertNothingPushed();
    expect(telegramCalls()[0][1]['text'])->toBe('Comando riservato agli admin.');
});

test('scan from the admin chat queues the import', function () {
    Queue::fake();

    webhook(textMessage('/scan', 100))->assertNoContent();

    Queue::assertPushed(ImportCardsFromSwuApiJob::class);
});

test('search without results warns the user', function () {
    webhook(textMessage('/search nessuno'))->assertNoContent();

    expect(telegramCalls())->toHaveCount(1)
        ->and(telegramCalls()[0][1]['text'])->toBe('Nessuna carta trovata per nessuno.');
});

test('search with a single result sends its photo', function () {
    lukeCards(1);

    webhook(textMessage('/search luke'))->assertNoContent();

    expect(array_column(telegramCalls(), 0))->toBe(['sendPhoto']);
});

test('search with many results sends an album of five and the list with the next button', function () {
    lukeCards(7);

    webhook(textMessage('/search luke'))->assertNoContent();

    [[$albumMethod, $album], [$listMethod, $list]] = telegramCalls();
    $buttons = $list['reply_markup']['inline_keyboard'][0];

    expect($albumMethod)->toBe('sendMediaGroup')
        ->and($album['media'])->toHaveCount(5)
        ->and($listMethod)->toBe('sendMessage')
        ->and($list['text'])->toContain('7 carte, pagina 1 di 2')->toContain('/carte/SOR/')
        ->and(array_column($buttons, 'text'))->toBe(['▶'])
        ->and(strlen($buttons[0]['callback_data']))->toBeLessThanOrEqual(64);
});

test('search ignores the variants', function () {
    $original = makeCard(['name' => 'Luke', 'front_art_path' => 'cards/SOR/a.png']);
    makeCard(['name' => 'Luke', 'original_card_id' => $original->id]);

    webhook(textMessage('/search luke'));

    expect(array_column(telegramCalls(), 0))->toBe(['sendPhoto']);
});

test('the next button replaces the old page with the new one, only once', function () {
    lukeCards(7);
    webhook(textMessage('/search luke'));
    $next = telegramCalls()[1][1]['reply_markup']['inline_keyboard'][0][0]['callback_data'];

    webhook(buttonPress($next))->assertNoContent();
    webhook(buttonPress($next))->assertNoContent(); // doppio tocco

    $calls = array_slice(telegramCalls(), 2);

    expect(array_column($calls, 0))
        ->toBe(['answerCallbackQuery', 'deleteMessages', 'sendMediaGroup', 'sendMessage', 'answerCallbackQuery'])
        ->and($calls[1][1]['message_ids'])->toBe([1, 2, 3, 4, 5, 6])
        ->and($calls[2][1]['media'])->toHaveCount(2)
        ->and(array_column($calls[3][1]['reply_markup']['inline_keyboard'][0], 'text'))->toBe(['◀']);
});

test('an expired search answers with a notice and sends nothing else', function () {
    lukeCards(7);
    webhook(textMessage('/search luke'));
    $next = telegramCalls()[1][1]['reply_markup']['inline_keyboard'][0][0]['callback_data'];
    Cache::flush();

    webhook(buttonPress($next))->assertNoContent();

    $calls = array_slice(telegramCalls(), 2);

    expect(array_column($calls, 0))->toBe(['answerCallbackQuery'])
        ->and($calls[0][1]['text'])->toBe('Ricerca scaduta, ripeti /search.');
});

test('a button of another chat cannot move the search', function () {
    lukeCards(7);
    webhook(textMessage('/search luke'));
    $next = telegramCalls()[1][1]['reply_markup']['inline_keyboard'][0][0]['callback_data'];

    webhook(buttonPress($next, 999));

    expect(array_column(array_slice(telegramCalls(), 2), 0))->toBe(['answerCallbackQuery']);
});
