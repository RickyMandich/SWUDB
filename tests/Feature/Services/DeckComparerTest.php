<?php

use App\Models\User;
use App\Services\DeckComparer;

/**
 * Four cards with known costs, and two decks that share some of them
 * Quattro carte con costi noti e due mazzi che ne condividono alcune
 */
function comparerSetup(): array
{
    $user = User::factory()->create(['name' => 'alice']);
    $c1 = makeCard(['name' => 'Uno', 'cost' => 1]);
    $c2 = makeCard(['name' => 'Due', 'cost' => 2]);
    $c3 = makeCard(['name' => 'Tre', 'cost' => 3]);
    $c4 = makeCard(['name' => 'Quattro', 'cost' => 2]);
    $a = makeDeck($user, [[$c1, 3], [$c2, 2], [$c3, 1]], ['name' => 'mazzo-a']);
    $b = makeDeck($user, [[$c1, 3], [$c2, 1], [$c4, 2]], ['name' => 'mazzo-b']);

    return [$a, $b, [$c1, $c2, $c3, $c4], $user];
}

test('it splits the cards into common, only in one deck and with a different quantity', function () {
    [$a, $b] = comparerSetup();

    $result = (new DeckComparer())->compare($a, $b);

    expect(collect($result['common'])->pluck('card.name')->all())->toEqualCanonicalizing(['Uno', 'Due'])
        ->and(collect($result['onlyA'])->pluck('card.name')->all())->toBe(['Tre'])
        ->and(collect($result['onlyB'])->pluck('card.name')->all())->toBe(['Quattro'])
        ->and(collect($result['changed'])->pluck('card.name')->all())->toBe(['Due']);

    $changed = $result['changed'][0];
    expect([$changed['a'], $changed['b']])->toBe([2, 1]);
});

test('sizes and similarity count the copies in common over the bigger deck', function () {
    [$a, $b] = comparerSetup();

    $result = (new DeckComparer())->compare($a, $b);

    // in comune: min(3,3) + min(2,1) = 4 copie su 6
    expect($result['sizeA'])->toBe(6)
        ->and($result['sizeB'])->toBe(6)
        ->and($result['sharedCopies'])->toBe(4)
        ->and($result['similarity'])->toEqualWithDelta(4 / 6 * 100, 1e-9);
});

test('the same deck is 100% similar to itself and decks without common cards are 0%', function () {
    [$a, $b, $cards, $user] = comparerSetup();
    $other = makeDeck($user, [[makeCard(['cost' => 5]), 4]], ['name' => 'estraneo']);

    $comparer = new DeckComparer();

    expect($comparer->compare($a, $a)['similarity'])->toBe(100.0)
        ->and($comparer->compare($a, $other)['similarity'])->toBe(0.0);
});

test('leader and base are not counted and are shown apart', function () {
    [$a, $b, , $user] = comparerSetup();
    $leader = makeCard(['type' => 'Leader', 'name' => 'Il Capo', 'unique_card' => true]);
    $base = makeCard(['type' => 'Base', 'name' => 'La Base']);
    $a->cards()->attach($leader->id, ['quantity' => 1]);
    $a->cards()->attach($base->id, ['quantity' => 1]);
    $a->unsetRelation('cards');

    $result = (new DeckComparer())->compare($a, $b);

    expect($result['sizeA'])->toBe(6)
        ->and(collect($result['onlyA'])->pluck('card.name')->all())->toBe(['Tre'])
        ->and($result['leadersA']->pluck('name')->all())->toBe(['Il Capo'])
        ->and($result['baseA']->name)->toBe('La Base')
        ->and($result['leadersB'])->toHaveCount(0)
        ->and($result['baseB'])->toBeNull();
});

test('the cost curves go from 0 to the highest cost of the two decks with no gaps', function () {
    [$a, $b] = comparerSetup();

    $result = (new DeckComparer())->compare($a, $b);

    // A: 3 carte di costo 1, 2 di costo 2, 1 di costo 3. B: 3 di costo 1, 1 + 2 di costo 2, nessuna di costo 3
    expect($result['curveA'])->toBe([0, 3, 2, 1])
        ->and($result['curveB'])->toBe([0, 3, 3, 0]);
});

test('two decks without cards are identical and have a flat curve', function () {
    $user = User::factory()->create();
    $a = makeDeck($user, [], ['name' => 'vuoto-a']);
    $b = makeDeck($user, [], ['name' => 'vuoto-b']);

    $result = (new DeckComparer())->compare($a, $b);

    expect($result['similarity'])->toBe(100.0)
        ->and($result['curveA'])->toBe([0])
        ->and($result['common'])->toBe([]);
});
