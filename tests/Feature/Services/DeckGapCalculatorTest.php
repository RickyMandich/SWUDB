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

it('restituisce le copie richieste dal mazzo per carta originale', function () {
    $user = User::factory()->create();
    $first = makeCard();
    $second = makeCard();
    $deck = makeDeck($user, [[$first, 3], [$second, 1]]);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['needed'])->toEqual([$first->id => 3, $second->id => 1]);
});

// ---------------------------------------------------------------- proxy (piano 21)

function ownProxies(User $user, $card, int $quantity): void
{
    ProxyCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => $quantity]);
}

it('le proxy non coprono le copie mancanti: le segnalano soltanto', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$card->id => 1])
        ->and($gap['proxy'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toEqual([$card->id => 2]);
});

it('con sole proxy il mazzo risulta tutto mancante', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 2]]);
    ownProxies($user, $card, 2);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['proxy'])->toEqual([$card->id => 2])
        ->and($gap['missing'])->toEqual([$card->id => 2]);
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
        ->and($gap['reservedElsewhere'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('una proxy usata da un altro mazzo assemblato non è proposta e non rende la carta impegnata', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 1]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownProxies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['proxy'])->toBe([])
        ->and($gap['reservedElsewhere'])->toBe([])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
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

// ---------------------------------------------------------------- prestiti per mazzo (piani 22 e 23)

it('un prestito copre le copie mancanti del suo mazzo e non conta come copia presente', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 2]]);
    makeLoan($user, $card, 'Luca', 1, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['proxy'])->toBe([])
        ->and($gap['loaned'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

it('i prestiti di più persone per lo stesso mazzo si sommano', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);
    makeLoan($user, $card, 'Luca', 1, $deck);
    makeLoan($user, $card, 'Anna', 2, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toEqual([$card->id => 3])
        ->and($gap['missing'])->toBe([]);
});

it('le copie si consumano nell\'ordine vere, prestiti, proxy', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 5, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$card->id => 1])
        ->and($gap['loaned'])->toEqual([$card->id => 2])
        ->and($gap['proxy'])->toBe([])
        ->and($gap['missing'])->toBe([]);
});

it('una proxy è segnalata solo per quello che copie vere e prestiti non coprono', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 5);
    makeLoan($user, $card, 'Luca', 1, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$card->id => 1])
        ->and($gap['loaned'])->toEqual([$card->id => 1])
        ->and($gap['proxy'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

it('un prestito sostituisce la proxy nel mazzo da torneo senza toglierla dal profilo', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 2]]);
    ownProxies($user, $card, 2);
    makeLoan($user, $card, 'Luca', 2, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toEqual([$card->id => 2])
        ->and($gap['proxy'])->toBe([])
        ->and($gap['missing'])->toBe([])
        ->and(ProxyCard::sole()->quantity)->toEqual(2);
});

it('i prestiti non si usano se le copie vere bastano', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]]);
    ownCopies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 2, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toEqual([$card->id => 1])
        ->and($gap['loaned'])->toBe([]);
});

it('il prestito di un altro mazzo dello stesso utente non copre questo mazzo', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $other = makeDeck($user, [[$card, 1]], ['name' => 'Altro mazzo']);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    makeLoan($user, $card, 'Luca', 1, $other);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toBe([])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

it('un prestito senza mazzo non copre nessun mazzo', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]]);
    makeLoan($user, $card, 'Luca', 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toBe([])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

it('un altro mazzo assemblato prende le copie vere, poi i suoi prestiti, poi le proxy', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $other = makeDeck($user, [[$card, 2]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);
    ownProxies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 1, $other);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    // l'altro mazzo usa la copia vera e il suo prestito: la proxy resta libera per questo mazzo, che però la carta non ce l'ha
    expect($gap['proxy'])->toEqual([$card->id => 1])
        ->and($gap['present'])->toBe([])
        ->and($gap['reservedElsewhere'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toBe([]);
});

it('il prestito di questo mazzo resta suo anche se un altro mazzo assemblato prende la copia vera', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 2]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);
    makeLoan($user, $card, 'Luca', 1, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['present'])->toBe([])
        ->and($gap['loaned'])->toEqual([$card->id => 1])
        ->and($gap['reservedElsewhere'])->toBe([])
        ->and($gap['missing'])->toBe([]);
});

it('quello che manca ancora è impegnato altrove solo per le copie che gli altri mazzi hanno preso', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 1]], ['name' => 'Altro mazzo', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 2]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['reservedElsewhere'])->toEqual([$card->id => 1])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

it('i prestiti di un altro utente non contano', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]]);
    makeLoan($other, $card, 'Luca', 5, $deck);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['loaned'])->toBe([])
        ->and($gap['missing'])->toEqual([$card->id => 1]);
});

// ---------------------------------------------------------------- mazzi che impegnano la carta (piano 23)

it('elenca gli altri mazzi assemblati che contengono la carta', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $unrelated = makeCard();
    makeDeck($user, [[$card, 2]], ['name' => 'Altro mazzo', 'assembled' => true]);
    makeDeck($user, [[$unrelated, 1]], ['name' => 'Un altro ancora', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 3);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['otherDecks'])->toEqual([$card->id => [['deck' => 'Altro mazzo', 'version' => 1, 'quantity' => 2]]]);
});

it('un mazzo non assemblato non impegna le copie e non compare tra gli altri mazzi', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeDeck($user, [[$card, 1]], ['name' => 'In costruzione']);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['otherDecks'])->toBe([])
        ->and($gap['present'])->toEqual([$card->id => 1]);
});

it('gli altri mazzi assemblati di un altro utente non impegnano nulla', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $card = makeCard();
    makeDeck($other, [[$card, 3]], ['name' => 'Mazzo altrui', 'assembled' => true]);
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'Questo mazzo']);
    ownCopies($user, $card, 1);

    $gap = app(DeckGapCalculator::class)->forDeck($deck->load('cards'), $user);

    expect($gap['otherDecks'])->toBe([])
        ->and($gap['present'])->toEqual([$card->id => 1]);
});
