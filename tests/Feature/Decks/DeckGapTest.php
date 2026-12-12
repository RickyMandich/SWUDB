<?php

use App\Models\CollectionCard;
use App\Models\ProxyCard;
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
    $loan = makeLoan($user, $original, 'Luca', 1, $deck);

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
    $first = makeLoan($user, $original, 'Luca', 1, $deck);
    $second = makeLoan($user, $original, 'Anna', 1, $deck);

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

// ---------------------------------------------------------------- vista "Tutte", prestiti per mazzo e lista da copiare (piano 23)

test('the all view lists every card of the deck with its breakdown', function () {
    $owned = makeCard();
    $absent = makeCard();
    $proxied = makeCard();
    [$user, $deck] = gapDeck([[$owned, 1], [$absent, 2], [$proxied, 1]]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $owned->id, 'quantity' => 1]);
    ProxyCard::create(['user_id' => $user->id, 'card_id' => $proxied->id, 'quantity' => 1]);

    $response = gapPage($user, $deck, '?mostra=tutte')->assertOk()
        ->assertSee('Tutte le carte del mazzo')
        ->assertSee('Carte mancanti')
        ->assertSee('Carte presenti');

    expect($response->viewData('mode'))->toBe('tutte')
        ->and($response->viewData('cards')->keys()->sort()->values()->all())->toBe(collect([$owned->id, $absent->id, $proxied->id])->sort()->values()->all())
        ->and($response->viewData('breakdown')[$owned->id])->toEqual(['present' => 1, 'loaned' => 0, 'proxy' => 0, 'reserved' => 0, 'missing' => 0])
        ->and($response->viewData('breakdown')[$absent->id])->toEqual(['present' => 0, 'loaned' => 0, 'proxy' => 0, 'reserved' => 0, 'missing' => 2])
        ->and($response->viewData('breakdown')[$proxied->id])->toEqual(['present' => 0, 'loaned' => 0, 'proxy' => 1, 'reserved' => 0, 'missing' => 1]);
});

test('an unknown mode falls back to the missing view', function () {
    [$user, $deck] = gapDeck([[makeCard(), 1]]);

    expect(gapPage($user, $deck, '?mostra=boh')->assertOk()->viewData('mode'))->toBe('mancanti');
});

test('a card with a proxy stays missing, with buy, loan and minus one proxy but not proxy plus one', function () {
    $card = makeCard();
    [$user, $deck] = gapDeck([[$card, 1]]);
    ProxyCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 1]);

    $page = gapPage($user, $deck)->assertOk()
        ->assertSee('Proxy utilizzabile ×1')
        ->assertSee('data-gap-add data-card="'.$card->id.'"', false)
        ->assertSee('data-gap-loan data-card="'.$card->id.'"', false)
        ->assertSee('data-gap-proxy data-card="'.$card->id.'" data-delta="-1"', false)
        ->assertDontSee('data-delta="1"', false);

    expect($page->viewData('summary')['missing'])->toBe(1);

    gapPage($user, $deck, '?mostra=presenti')->assertOk()
        ->assertDontSee('Coperte da proxy')
        ->assertDontSee('data-gap-proxy data-card', false);
});

test('a loan marked on a card covered by a proxy takes the place of the proxy for this deck only', function () {
    $card = makeCard();
    [$user, $deck] = gapDeck([[$card, 1]]);
    ProxyCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 1]);

    $this->actingAs($user)->postJson(route('loans.store'), ['card_id' => $card->id, 'deck_id' => $deck->id, 'lender_name' => 'Luca'])->assertOk();

    $summary = gapPage($user, $deck)->assertOk()->viewData('summary');
    expect($summary['loaned'])->toBe(1)
        ->and($summary['proxy'])->toBe(0)
        ->and(ProxyCard::sole()->quantity)->toEqual(1);
});

test('a loan recorded for another deck does not cover this one', function () {
    $card = makeCard();
    [$user, $deck] = gapDeck([[$card, 1]]);
    $other = makeDeck($user, [[$card, 1]], ['name' => 'altro-mazzo']);
    makeLoan($user, $card, 'Luca', 1, $other);

    $summary = gapPage($user, $deck)->assertOk()->viewData('summary');
    expect($summary['loaned'])->toBe(0)
        ->and($summary['missing'])->toBe(1);
});

test('only the loans of this deck are listed with the give back button', function () {
    $card = makeCard();
    [$user, $deck] = gapDeck([[$card, 1]]);
    $other = makeDeck($user, [[$card, 1]], ['name' => 'altro-mazzo']);
    $mine = makeLoan($user, $card, 'Luca', 1, $deck);
    $notMine = makeLoan($user, $card, 'Anna', 1, $other);

    $response = gapPage($user, $deck, '?mostra=tutte')->assertOk()
        ->assertSee('data-gap-return data-loan="'.$mine->id.'"', false)
        ->assertDontSee('data-gap-return data-loan="'.$notMine->id.'"', false);

    expect($response->viewData('loanLines')[$card->id]->pluck('lender_name')->all())->toBe(['Luca']);
});

test('the page says which other assembled decks hold the card', function () {
    $card = makeCard();
    [$user, $deck] = gapDeck([[$card, 1]]);
    makeDeck($user, [[$card, 2]], ['name' => 'Altro mazzo', 'assembled' => true]);

    gapPage($user, $deck)->assertOk()->assertSee('Anche in: Altro mazzo v1 ×2');
    gapPage($user, $deck, '?mostra=tutte')->assertOk()->assertSee('Anche in: Altro mazzo v1 ×2');
});

test('the export rows have the number padded to the digits of the highest number of the expansion', function () {
    $first = makeCard(['expansion' => 'EXA', 'number' => 5, 'name' => 'Alfa', 'title' => 'Il primo', 'rarity' => 'Rara']);
    $second = makeCard(['expansion' => 'EXA', 'number' => 123, 'name' => 'Beta', 'rarity' => 'Comune']);
    [$user, $deck] = gapDeck([[$second, 1], [$first, 2]]);

    $rows = gapPage($user, $deck)->assertOk()->viewData('exportRows');

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toMatchArray(['expansion' => 'EXA', 'number' => '005', 'name' => 'Alfa', 'title' => 'Il primo', 'rarity' => 'Rara', 'missing' => 2, 'proxy' => 0, 'loaned' => 0])
        ->and($rows[1])->toMatchArray(['number' => '123', 'name' => 'Beta', 'title' => null, 'rarity' => 'Comune', 'missing' => 1]);
});

test('the padding counts the cards of the expansion that are not in the deck too', function () {
    $inDeck = makeCard(['expansion' => 'EXB', 'number' => 7]);
    makeCard(['expansion' => 'EXB', 'number' => 256]);
    [$user, $deck] = gapDeck([[$inDeck, 1]]);

    expect(gapPage($user, $deck)->assertOk()->viewData('exportRows')[0]['number'])->toBe('007');
});

test('the export rows count held elsewhere and proxied copies as missing and keep loans apart', function () {
    $card = makeCard(['rarity' => 'Rara']);
    [$user, $deck] = gapDeck([[$card, 3]]);
    makeDeck($user, [[$card, 1]], ['name' => 'Altro mazzo', 'assembled' => true]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 1]);
    ProxyCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 1]);
    makeLoan($user, $card, 'Luca', 1, $deck);

    $page = gapPage($user, $deck)->assertOk();
    $rows = $page->viewData('exportRows');

    // il mazzo ha 1 prestito; ne mancano 2 (la copia vera è dell'altro mazzo), di cui 1 sostituibile con la proxy
    expect($page->viewData('summary')['reserved'])->toBe(1)
        ->and($page->viewData('summary')['missing'])->toBe(1)
        ->and($rows)->toHaveCount(1)
        ->and($rows[0])->toMatchArray(['missing' => 2, 'proxy' => 1, 'loaned' => 1]);
});

test('the rarities of the export are the ones of the listed cards, in the usual order', function () {
    $rare = makeCard(['rarity' => 'Rara']);
    $common = makeCard(['rarity' => 'Comune']);
    [$user, $deck] = gapDeck([[$rare, 1], [$common, 1]]);

    expect(gapPage($user, $deck)->assertOk()->viewData('rarities'))->toBe(['Comune', 'Rara']);
});

test('with nothing to list the export box says so', function () {
    $card = makeCard();
    [$user, $deck] = gapDeck([[$card, 1]]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 1]);

    $page = gapPage($user, $deck)->assertOk()->assertSee("Non c'è nessuna carta da elencare", false);

    expect($page->viewData('exportRows'))->toBe([])
        ->and($page->viewData('rarities'))->toBe([]);
});
