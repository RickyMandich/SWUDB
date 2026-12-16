<?php

use App\Models\CollectionCard;
use App\Models\Expansion;
use App\Models\User;
use App\Services\SetCompletion;

/**
 * Set row of the result by code
 * Riga del risultato per codice del set
 */
function setCompletionRow(User $user, string $set): ?array
{
    return (new SetCompletion())->forUser($user)->firstWhere('set', $set);
}

function ownCard(User $user, $card, int $quantity = 1): void
{
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => $quantity]);
}

test('it counts the owned originals out of the existing ones', function () {
    $user = User::factory()->create();
    $a = makeCard(['expansion' => 'SOR']);
    makeCard(['expansion' => 'SOR']);
    makeCard(['expansion' => 'SOR']);
    ownCard($user, $a);

    expect(setCompletionRow($user, 'SOR'))->toMatchArray(['set' => 'SOR', 'total' => 3, 'owned' => 1, 'missing' => 2])
        ->and(setCompletionRow($user, 'SOR')['percent'])->toEqualWithDelta(100 / 3, 1e-9);
});

test('a variant counts as its original', function () {
    $user = User::factory()->create();
    $original = makeCard(['expansion' => 'SOR']);
    makeCard(['expansion' => 'SOR']);
    $variant = makeCard(['expansion' => 'SOR', 'original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    ownCard($user, $variant);

    expect(setCompletionRow($user, 'SOR'))->toMatchArray(['total' => 2, 'owned' => 1, 'missing' => 1]);
});

test('two versions of the same card count once', function () {
    $user = User::factory()->create();
    $original = makeCard(['expansion' => 'SOR']);
    $variant = makeCard(['expansion' => 'SOR', 'original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    ownCard($user, $original);
    ownCard($user, $variant, 3);

    expect(setCompletionRow($user, 'SOR'))->toMatchArray(['total' => 1, 'owned' => 1, 'missing' => 0]);
});

test('a variant of another set counts for the set of its original', function () {
    $user = User::factory()->create();
    $original = makeCard(['expansion' => 'SOR']);
    Expansion::create(['expansion' => 'PRM', 'legal_date' => '2024-03-08', 'rotation' => '1', 'group_main_expansion' => 'SOR']);
    $promoVariant = makeCard(['expansion' => 'PRM', 'original_card_id' => $original->id, 'variant_type' => 'Promo']);
    ownCard($user, $promoVariant);

    expect(setCompletionRow($user, 'SOR'))->toMatchArray(['total' => 1, 'owned' => 1])
        ->and(setCompletionRow($user, 'PRM'))->toBeNull();
});

test('promo and subset cards do not enter the totals', function () {
    $user = User::factory()->create();
    makeCard(['expansion' => 'SOR']);
    Expansion::create(['expansion' => 'SORT', 'legal_date' => '2024-03-08', 'rotation' => '1', 'group_main_expansion' => 'SOR']);
    makeCard(['expansion' => 'SORT']);
    makeCard(['expansion' => 'SORT']);

    $sets = (new SetCompletion())->forUser($user);

    expect($sets->pluck('set')->all())->toBe(['SOR'])
        ->and($sets->first()['total'])->toBe(1);
});

test('the collection of another user is ignored', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $card = makeCard(['expansion' => 'SOR']);
    ownCard($bob, $card);

    expect(setCompletionRow($alice, 'SOR'))->toMatchArray(['owned' => 0, 'missing' => 1])
        ->and(setCompletionRow($alice, 'SOR')['percent'])->toBe(0.0)
        ->and(setCompletionRow($bob, 'SOR')['percent'])->toBe(100.0);
});

test('a set without cards is left out and sets are sorted from the newest', function () {
    $user = User::factory()->create();
    Expansion::create(['expansion' => 'VUOTO', 'legal_date' => '2030-01-01', 'rotation' => '1']);
    makeCard(['expansion' => 'SOR']); // legal_date 2024-03-08 (makeCard)
    Expansion::create(['expansion' => 'LAW', 'legal_date' => '2025-11-14', 'rotation' => '1']);
    makeCard(['expansion' => 'LAW']);

    expect((new SetCompletion())->forUser($user)->pluck('set')->all())->toBe(['LAW', 'SOR']);
});

test('a user without cards gets zero percent everywhere and nobody gets an error without sets', function () {
    $user = User::factory()->create();

    expect((new SetCompletion())->forUser($user))->toHaveCount(0);

    makeCard(['expansion' => 'SOR']);
    expect(setCompletionRow($user, 'SOR')['percent'])->toBe(0.0);
});
