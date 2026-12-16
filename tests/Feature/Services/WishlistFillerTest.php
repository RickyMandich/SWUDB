<?php

use App\Models\CollectionCard;
use App\Models\User;
use App\Models\WishlistCard;
use App\Services\WishlistFiller;

// carta "a": 3 mancanti e 2 impegnate, 4 con proxy (3 sulle mancanti, 1 sulle impegnate), 1 in prestito
$gap = [
    'missing' => ['a' => 3],
    'reservedElsewhere' => ['a' => 2],
    'loaned' => ['a' => 1],
    'proxy' => ['a' => 4],
];

test('every combination of the three choices', function (bool $proxy, bool $reserved, bool $loaned, int $expected) use ($gap) {
    expect(WishlistFiller::fromGap($gap, $proxy, $reserved, $loaned)['a'] ?? 0)->toBe($expected);
})->with([
    'default' => [true, false, true, 4],
    'tutto' => [true, true, true, 6],
    'niente proxy' => [false, false, false, 0],
    'niente proxy, con impegnate' => [false, true, false, 1],
    'niente proxy, con prestiti' => [false, false, true, 1],
    'solo mancanti' => [true, false, false, 3],
    'mancanti e impegnate' => [true, true, false, 5],
]);

test('raise never lowers and never sums', function () {
    $user = User::factory()->create();
    [$low, $high, $new] = [makeCard(), makeCard(), makeCard()];
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $low->id, 'quantity' => 1]);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $high->id, 'quantity' => 5]);
    $quantities = [$low->id => 2, $high->id => 2, $new->id => 3];

    expect(app(WishlistFiller::class)->raise($user, $quantities))->toBe(2)
        ->and(app(WishlistFiller::class)->raise($user, $quantities))->toBe(0);

    expect($user->wishlistCards()->pluck('quantity', 'card_id')->all())
        ->toEqual([$low->id => 2, $high->id => 5, $new->id => 3]);
});

// ---------------------------------------------------------------- piano 37: completa la collezione

/** card id => wished copies */
function wishesOf(User $user): array
{
    return $user->wishlistCards()->pluck('quantity', 'card_id')->map(fn ($q) => (int) $q)->all();
}

test('fill raises the wishes up to the target and never lowers or removes them', function () {
    $user = User::factory()->create();
    [$luke, $vader, $leia, $none] = [makeCard(), makeCard(), makeCard(), makeCard()];
    $variant = makeCard(['original_card_id' => $vader->id, 'variant_type' => 'Hyperspace']);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $luke->id, 'quantity' => 1]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $vader->id, 'quantity' => 1]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $variant->id, 'quantity' => 1]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $leia->id, 'quantity' => 4]);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $luke->id, 'quantity' => 9]); // più alto: resta
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $leia->id, 'quantity' => 2]); // già completa: resta

    expect(app(WishlistFiller::class)->fill($user, 3, 3))->toBe(2)
        ->and(wishesOf($user))->toEqual([$luke->id => 9, $leia->id => 2, $vader->id => 1, $none->id => 3]);
});

test('fill skips tokens, uses the second number for leaders and bases, and 0 leaves them alone', function () {
    $user = User::factory()->create();
    $unit = makeCard();
    $leader = makeCard(['type' => 'Leader']);
    $base = makeCard(['type' => 'Base']);
    makeCard(['type' => 'Segnalino Unità']);

    app(WishlistFiller::class)->fill($user, 3, 1);
    expect(wishesOf($user))->toEqual([$unit->id => 3, $leader->id => 1, $base->id => 1]);

    app(WishlistFiller::class)->fill($user, 2, 0);
    expect(wishesOf($user))->toEqual([$unit->id => 3, $leader->id => 1, $base->id => 1]);
});

test('fill handles more cards than one block and leaves the other users alone', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    foreach (range(1, 520) as $i) {
        $card = makeCard();
    }
    WishlistCard::create(['user_id' => $bob->id, 'card_id' => $card->id, 'quantity' => 7]);

    expect(app(WishlistFiller::class)->fill($alice, 3, 3))->toBe(520)
        ->and($alice->wishlistCards()->count())->toBe(520)
        ->and(wishesOf($bob))->toEqual([$card->id => 7]);
});
