<?php

use App\Models\User;

/**
 * Card page of the given card
 * Pagina di dettaglio della carta indicata
 */
function cardPage($test, $card, ?User $viewer = null)
{
    $request = $viewer ? $test->actingAs($viewer) : $test;

    return $request->get(route('cards.show', [$card->expansion, $card->number]))->assertOk();
}

test('a deck with several versions counts once, with its latest version', function () {
    $card = makeCard();
    $user = User::factory()->create(['name' => 'alice']);
    $v1 = makeDeck($user, [[$card, 2]], ['name' => 'evoluto']);
    makeDeck($user, [[$card, 3]], ['name' => 'evoluto', 'version' => 2, 'previous_version_id' => $v1->id]);

    $response = cardPage($this, $card);

    expect($response->viewData('decksCount'))->toBe(1)
        ->and($response->viewData('decks')->first()->version)->toBe(2)
        ->and((int) $response->viewData('decks')->first()->copies)->toBe(3);
});

test('private decks of other users are hidden and not counted, the own private ones are shown', function () {
    $card = makeCard();
    $alice = User::factory()->create(['name' => 'alice']);
    $bob = User::factory()->create(['name' => 'bob']);
    makeDeck($alice, [[$card, 1]], ['name' => 'segreto-di-alice', 'is_public' => false]);
    makeDeck($bob, [[$card, 1]], ['name' => 'pubblico-di-bob']);

    $asGuest = cardPage($this, $card);
    $asBob = cardPage($this, $card, $bob);
    $asAlice = cardPage($this, $card, $alice);

    expect($asGuest->viewData('decksCount'))->toBe(1)
        ->and($asBob->viewData('decksCount'))->toBe(1)
        ->and($asAlice->viewData('decksCount'))->toBe(2);
    $asGuest->assertDontSee('segreto-di-alice')->assertSee('pubblico-di-bob');
    $asAlice->assertSee('segreto-di-alice');
});

test('the copies shown are the ones of the deck and the order is by decreasing copies', function () {
    $card = makeCard();
    $user = User::factory()->create(['name' => 'alice']);
    makeDeck($user, [[$card, 1]], ['name' => 'una-copia']);
    makeDeck($user, [[$card, 3]], ['name' => 'tre-copie']);
    makeDeck($user, [[$card, 2]], ['name' => 'due-copie']);

    $decks = cardPage($this, $card)->viewData('decks');

    expect($decks->pluck('name')->all())->toBe(['tre-copie', 'due-copie', 'una-copia'])
        ->and($decks->map(fn ($deck) => (int) $deck->copies)->all())->toBe([3, 2, 1]);
});

test('beyond 12 decks the page lists 12 and sums up the rest', function () {
    $card = makeCard();
    $user = User::factory()->create(['name' => 'alice']);
    foreach (range(1, 14) as $i) {
        makeDeck($user, [[$card, 1]], ['name' => "mazzo-{$i}"]);
    }

    $response = cardPage($this, $card);

    expect($response->viewData('decksCount'))->toBe(14)
        ->and($response->viewData('decks'))->toHaveCount(12);
    $response->assertSee('e altri 2');
});

test('a card used by no deck says so', function () {
    $card = makeCard();

    cardPage($this, $card)->assertSee('Nessun mazzo usa questa carta.')->assertSee('Usata nei mazzi (0)');
});

test('the deck line shows owner, format and leaders', function () {
    $card = makeCard();
    $leader = makeCard(['type' => 'Leader', 'name' => 'Sabine Wren', 'unique_card' => true]);
    $user = User::factory()->create(['name' => 'alice']);
    makeDeck($user, [[$card, 2], [$leader, 1]], ['name' => 'ribelli', 'format' => 'eternal']);

    cardPage($this, $card)->assertSee('ribelli')->assertSee('alice')->assertSee('Eternal')->assertSee('Sabine Wren');
});
