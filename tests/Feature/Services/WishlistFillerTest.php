<?php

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
