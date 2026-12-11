<?php

use App\Models\CollectionCard;
use App\Models\ProxyCard;
use App\Models\User;
use App\Services\DeckGapCalculator;

function ownCopies(User $user, $card, int $quantity): void
{
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => $quantity]);
}

it('conta le copie delle varianti come copie dell\'originale', function () {
    $user = User::factory()->create();
    $original = makeCard(['expansion' => 'SOR']);
    $hyperspace = makeCard(['expansion' => 'SOROP', 'original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    $deck = makeDeck($user, [[$original, 3]]);
    ownCopies($user, $original, 1);
    ownCopies($user, $hyperspace, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$original->id => 2])
        ->and($gap['missing'])->toEqual([$original->id => 1])
        ->and($gap['reservedElsewhere'])->toBe([]);
});

it('chi ha solo una variante non ha l\'originale tra le mancanti', function () {
    $user = User::factory()->create();
    $original = makeCard(['expansion' => 'SOR']);
    $showcase = makeCard(['expansion' => 'SORSH', 'original_card_id' => $original->id, 'variant_type' => 'Showcase']);
    $deck = makeDeck($user, [[$original, 1]]);
    ownCopies($user, $showcase, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['missing'])->toBe([])
        ->and($gap['present'])->toEqual([$original->id => 1]);
});

it('le copie impegnate in un altro mazzo assemblato si sottraggono anche se la copia posseduta è una variante', function () {
    $user = User::factory()->create();
    $original = makeCard(['expansion' => 'SOR']);
    $hyperspace = makeCard(['expansion' => 'SOROP', 'original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    makeDeck($user, [[$original, 1]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$original, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $hyperspace, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['reservedElsewhere'])->toEqual([$original->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('le copie di un altro utente non contano', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $original = makeCard(['expansion' => 'SOR']);
    $deck = makeDeck($user, [[$original, 2]]);
    ownCopies($other, $original, 5);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['missing'])->toEqual([$original->id => 2]);
});

// ---------------------------------------------------------------- proxy (piano 21)

function ownProxies(User $user, $card, int $quantity): void
{
    ProxyCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => $quantity]);
}

it('le proxy coprono le copie mancanti e non contano come copie presenti', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$card->id => 1])
        ->and($gap['proxy'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

it('le proxy da sole possono coprire tutto il mazzo', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 2]]);
    ownProxies($user, $card, 2);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['proxy'])->toEqual([$card->id => 2])
        ->and($gap['missing'])->toBe([]);
});

it('le proxy non si usano se le copie vere bastano', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]]);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 2);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$card->id => 1])
        ->and($gap['proxy'])->toBe([]);
});

it('un mazzo assemblato impegna le copie vere e poi le proxy', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 2]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['proxy'])->toBe([])
        ->and($gap['reservedElsewhere'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('se l\'altro mazzo assemblato usa solo la copia vera restano libere le proxy', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 1]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['proxy'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('le proxy di un altro utente non contano', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]]);
    ownProxies($other, $card, 5);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['proxy'])->toBe([])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

// ---------------------------------------------------------------- prestiti (piano 22)

it('un prestito copre le copie mancanti e non conta come copia presente', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 2]]);
    makeLoan($user, $card, 'Luca', 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['proxy'])->toBe([])
        ->and($gap['loaned'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

it('i prestiti di più persone si sommano', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);
    makeLoan($user, $card, 'Luca', 1);
    makeLoan($user, $card, 'Anna', 2);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toEqual([$card->id => 3])
        ->and($gap['missing'])->toBe([]);
});

it('le copie si consumano nell\'ordine vere, proxy, prestiti', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 5);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$card->id => 1])
        ->and($gap['proxy'])->toEqual([$card->id => 1])
        ->and($gap['loaned'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('i prestiti non si usano se le copie vere e le proxy bastano', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 2]]);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 2);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toBe([])
        ->and($gap['missing'])->toBe([]);
});

it('un mazzo assemblato impegna prima le copie vere e le proxy e poi i prestiti', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 2]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['loaned'])->toBe([])
        ->and($gap['reservedElsewhere'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('se l\'altro mazzo assemblato usa solo la copia vera resta libero il prestito', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 1]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['loaned'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('i prestiti di un altro utente non contano', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]]);
    makeLoan($other, $card, 'Luca', 5);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toBe([])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});
