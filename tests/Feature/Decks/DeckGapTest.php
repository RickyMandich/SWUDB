<?php

use App\Models\CollectionCard;
use App\Models\User;

/**
 * Deck of a user with a fixed name, so the gap URL is predictable
 * Mazzo di un utente con nome fisso, così l'URL della pagina delle carte mancanti è prevedibile
 */
function gapDeck(array $cards = [], array $attributes = []): array
{
    $user = User::factory()->create(['name' => 'gapuser']);

    return [$user, makeDeck($user, $cards, $attributes + ['name' => 'mazzo-gap'])];
}

function gapPage(User $user, $deck, string $query = '')
{
    return test()->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]).$query);
}

// ---------------------------------------------------------------- acquisti (piano 20)

test('guests are sent to the login from the gap page', function () {
    [$user, $deck] = gapDeck();

    $this->get(route('decks.gap', [$user->name, $deck->name]))->assertRedirect(route('login'));
});

test('a missing card has the buy button and its variants in the menu', function () {
    $original = makeCard();
    $hyperspace = makeCard(['expansion' => 'SOROP', 'original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    [$user, $deck] = gapDeck([[$original, 2]]);

    gapPage($user, $deck)->assertOk()
        ->assertSee('data-gap-add data-card="'.$original->id.'"', false)
        ->assertSee('data-gap-add data-card="'.$hyperspace->id.'"', false)
        ->assertSee('Hyperspace');
});

test('a card without variants has the buy button but no menu', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 1]]);

    gapPage($user, $deck)->assertOk()
        ->assertSee('data-gap-add data-card="'.$original->id.'"', false)
        ->assertDontSee('Scegli la versione acquistata');
});

test('buying a variant from the gap page covers the missing copy of the original', function () {
    $original = makeCard();
    $hyperspace = makeCard(['expansion' => 'SOROP', 'original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    [$user, $deck] = gapDeck([[$original, 1]]);

    expect(gapPage($user, $deck)->viewData('summary')['missing'])->toBe(1);

    $this->actingAs($user)->postJson(route('collection.add'), ['card_id' => $hyperspace->id])->assertOk();

    $summary = gapPage($user, $deck)->viewData('summary');
    expect($summary['missing'])->toBe(0)
        ->and($summary['present'])->toBe(1)
        ->and(CollectionCard::sole()->card_id)->toBe($hyperspace->id);
});

test('a card that is not missing has no buy button', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 1]]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $original->id, 'quantity' => 1]);

    gapPage($user, $deck)->assertOk()->assertDontSee('data-gap-add data-card', false);
});

test('the present list has no buy buttons', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 2]]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $original->id, 'quantity' => 1]);

    gapPage($user, $deck, '?mostra=presenti')->assertOk()->assertDontSee('data-gap-add data-card', false);
});

// ---------------------------------------------------------------- prestiti (piano 22)

test('a missing card has the loan button with the name and quantity fields', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 1]]);

    gapPage($user, $deck)->assertOk()
        ->assertSee('data-gap-loan data-card="'.$original->id.'"', false)
        ->assertSee('list="lender-names"', false);
});

test('a card that is not missing has no loan button', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 1]]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $original->id, 'quantity' => 1]);

    gapPage($user, $deck)->assertOk()->assertDontSee('data-gap-loan data-card', false);
});

test('the present list has no loan button', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 2]]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $original->id, 'quantity' => 1]);

    gapPage($user, $deck, '?mostra=presenti')->assertOk()->assertDontSee('data-gap-loan data-card', false);
});

test('a loan covers the missing copy and is listed with the lender and the give back button', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 1]]);
    $loan = makeLoan($user, $original, 'Luca', 1);

    $summary = gapPage($user, $deck)->assertOk()->viewData('summary');
    expect($summary['loaned'])->toBe(1)
        ->and($summary['missing'])->toBe(0);

    gapPage($user, $deck, '?mostra=presenti')->assertOk()
        ->assertSee('Coperte da prestiti')
        ->assertSee('Luca')
        ->assertSee('data-gap-return data-loan="'.$loan->id.'"', false);
});

test('every loan line of the card is listed, one per lender', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 2]]);
    $first = makeLoan($user, $original, 'Luca', 1);
    $second = makeLoan($user, $original, 'Anna', 1);

    gapPage($user, $deck, '?mostra=presenti')->assertOk()
        ->assertSee('Luca')
        ->assertSee('data-gap-return data-loan="'.$first->id.'"', false)
        ->assertSee('data-gap-return data-loan="'.$second->id.'"', false);
});

test('the lender names suggested are only the ones of the logged user, without duplicates', function () {
    $original = makeCard();
    $other = makeCard();
    [$user, $deck] = gapDeck([[$original, 1]]);
    makeLoan($user, $original, 'Luca', 1);
    makeLoan($user, $other, 'Luca', 1);
    makeLoan($user, $other, 'Anna', 1);
    makeLoan(User::factory()->create(), $other, 'Mario', 1);

    $names = gapPage($user, $deck)->assertOk()->viewData('lenderNames');

    expect($names->all())->toBe(['Anna', 'Luca']);
});

test('the loans of another user do not cover the deck', function () {
    $original = makeCard();
    [$user, $deck] = gapDeck([[$original, 1]]);
    makeLoan(User::factory()->create(), $original, 'Luca', 3);

    $summary = gapPage($user, $deck)->assertOk()->viewData('summary');
    expect($summary['loaned'])->toBe(0)
        ->and($summary['missing'])->toBe(1);
});
