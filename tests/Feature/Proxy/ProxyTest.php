<?php

use App\Models\ProxyCard;
use App\Models\User;

function adjustProxy(User $user, string $cardId, mixed $delta)
{
    return test()->actingAs($user)->patchJson(route('proxy.adjust'), ['card_id' => $cardId, 'delta' => $delta]);
}

test('guests cannot change the proxies', function () {
    $this->patchJson(route('proxy.adjust'), ['card_id' => makeCard()->id, 'delta' => 1])->assertUnauthorized();

    expect(ProxyCard::count())->toBe(0);
});

test('proxies are added and removed with a delta', function () {
    $user = User::factory()->create();
    $card = makeCard();

    adjustProxy($user, $card->id, 2)->assertOk()->assertJson(['status' => 'ok', 'card_id' => $card->id, 'quantity' => 2]);
    adjustProxy($user, $card->id, 1)->assertOk()->assertJson(['quantity' => 3]);
    adjustProxy($user, $card->id, -1)->assertOk()->assertJson(['quantity' => 2]);

    expect(ProxyCard::sole()->quantity)->toEqual(2);
});

test('the row is deleted when the proxies reach zero and the quantity never goes below it', function () {
    $user = User::factory()->create();
    $card = makeCard();

    adjustProxy($user, $card->id, 1);
    adjustProxy($user, $card->id, -5)->assertOk()->assertJson(['quantity' => 0]);

    expect(ProxyCard::count())->toBe(0);

    adjustProxy($user, $card->id, -1)->assertOk()->assertJson(['quantity' => 0]);

    expect(ProxyCard::count())->toBe(0);
});

test('proxies stop at the maximum of the column', function () {
    $user = User::factory()->create();
    $card = makeCard();

    adjustProxy($user, $card->id, 65535)->assertOk();
    adjustProxy($user, $card->id, 5)->assertOk()->assertJson(['quantity' => 65535]);

    expect(ProxyCard::sole()->quantity)->toEqual(65535);
});

test('invalid deltas are refused', function (mixed $delta) {
    adjustProxy(User::factory()->create(), makeCard()->id, $delta)->assertUnprocessable();

    expect(ProxyCard::count())->toBe(0);
})->with([0, 'tre', 1.5, 65536, -65536, '']);

test('only original cards can have proxies', function () {
    $user = User::factory()->create();
    $original = makeCard();
    $variant = makeCard(['original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);

    adjustProxy($user, $variant->id, 1)->assertUnprocessable();
    adjustProxy($user, 'XXX999', 1)->assertUnprocessable();

    expect(ProxyCard::count())->toBe(0);
});

test('each user changes only their own proxies', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    $card = makeCard();

    adjustProxy($alice, $card->id, 2);
    adjustProxy($bob, $card->id, 1);
    adjustProxy($bob, $card->id, -1);

    expect(ProxyCard::sole()->user_id)->toBe($alice->id)
        ->and(ProxyCard::sole()->quantity)->toEqual(2);
});

test('the gap page shows the proxy button on missing cards and the remove button on covered ones', function () {
    $user = User::factory()->create(['name' => 'proxyuser']);
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'mazzo-proxy']);

    $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]))->assertOk()
        ->assertSee('data-gap-proxy data-card="'.$card->id.'" data-delta="1"', false);

    adjustProxy($user, $card->id, 1);

    $page = $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]));
    expect($page->viewData('summary')['proxy'])->toBe(1)
        ->and($page->viewData('summary')['missing'])->toBe(0);

    $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]).'?mostra=presenti')->assertOk()
        ->assertSee('Coperte da proxy')
        ->assertSee('data-gap-proxy data-card="'.$card->id.'" data-delta="-1"', false);
});
