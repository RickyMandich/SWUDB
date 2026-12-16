<?php

use App\Models\CollectionCard;
use App\Models\User;
use App\Models\WishlistCard;

function setQuantity(User $user, string $cardId, mixed $quantity)
{
    return test()->actingAs($user)->patchJson(route('collection.update'), ['card_id' => $cardId, 'quantity' => $quantity]);
}

test('guests cannot open or change the collection', function () {
    $this->get(route('collection.index'))->assertRedirect(route('login'));
    $this->patchJson(route('collection.update'), ['card_id' => makeCard()->id, 'quantity' => 1])->assertUnauthorized();

    expect(CollectionCard::count())->toBe(0);
});

test('a quantity is created, updated and removed at zero', function () {
    $user = User::factory()->create();
    $card = makeCard();

    setQuantity($user, $card->id, 2)->assertOk();
    expect(CollectionCard::sole()->quantity)->toEqual(2);

    setQuantity($user, $card->id, 5)->assertOk();
    expect(CollectionCard::sole()->quantity)->toEqual(5);

    setQuantity($user, $card->id, 0)->assertOk();
    expect(CollectionCard::count())->toBe(0);
});

test('invalid quantities and unknown cards are refused', function (mixed $quantity) {
    setQuantity(User::factory()->create(), makeCard()->id, $quantity)->assertUnprocessable();

    expect(CollectionCard::count())->toBe(0);
})->with([-1, 65536, 'tre', 1.5, '']);

test('an unknown card is refused', function () {
    setQuantity(User::factory()->create(), 'XXX999', 1)->assertUnprocessable();
});

test('each user sees and changes only their own copies', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    $card = makeCard();

    setQuantity($alice, $card->id, 3);
    setQuantity($bob, $card->id, 1);
    setQuantity($bob, $card->id, 0);

    expect(CollectionCard::sole()->user_id)->toBe($alice->id);

    $seen = $this->actingAs($bob)->get(route('collection.index'))->assertOk()->viewData('cards');
    expect($seen->first()->collectionCards)->toHaveCount(0);

    $seen = $this->actingAs($alice)->get(route('collection.index'))->assertOk()->viewData('cards');
    expect($seen->first()->collectionCards->sole()->quantity)->toEqual(3);
});

test('the collection lists the variants and counts them apart', function () {
    $user = User::factory()->create();
    $original = makeCard();
    $variant = makeCard(['original_card_id' => $original->id]);

    setQuantity($user, $variant->id, 2)->assertOk();

    $cards = $this->actingAs($user)->get(route('collection.index'))->assertOk()->viewData('cards');

    expect($cards->total())->toBe(2)
        ->and(CollectionCard::sole()->card_id)->toBe($variant->id);
});

// ---------------------------------------------------------------- aggiunta (piano 20)

function addCopies(User $user, string $cardId, mixed ...$quantity)
{
    return test()->actingAs($user)->postJson(route('collection.add'), ['card_id' => $cardId] + ($quantity ? ['quantity' => $quantity[0]] : []));
}

test('guests cannot add copies', function () {
    $this->postJson(route('collection.add'), ['card_id' => makeCard()->id])->assertUnauthorized();

    expect(CollectionCard::count())->toBe(0);
});

test('adding sums to the current quantity instead of replacing it', function () {
    $user = User::factory()->create();
    $card = makeCard();

    addCopies($user, $card->id)->assertOk()->assertJson(['status' => 'ok', 'card_id' => $card->id, 'quantity' => 1]);
    addCopies($user, $card->id, 2)->assertOk()->assertJson(['quantity' => 3]);

    expect(CollectionCard::sole()->quantity)->toEqual(3);
});

test('adding stops at the maximum of the column', function () {
    $user = User::factory()->create();
    $card = makeCard();

    addCopies($user, $card->id, 65535)->assertOk();
    addCopies($user, $card->id, 5)->assertOk()->assertJson(['quantity' => 65535]);

    expect(CollectionCard::sole()->quantity)->toEqual(65535);
});

test('invalid quantities and unknown cards are refused when adding', function (mixed $quantity) {
    addCopies(User::factory()->create(), makeCard()->id, $quantity)->assertUnprocessable();

    expect(CollectionCard::count())->toBe(0);
})->with([0, -1, 65536, 'tre', 1.5]);

test('an unknown card is refused when adding', function () {
    addCopies(User::factory()->create(), 'XXX999')->assertUnprocessable();
});

test('adding changes only the copies of the logged user', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    $card = makeCard();

    addCopies($alice, $card->id, 2);
    addCopies($bob, $card->id);

    expect(CollectionCard::where('user_id', $alice->id)->sole()->quantity)->toEqual(2)
        ->and(CollectionCard::where('user_id', $bob->id)->sole()->quantity)->toEqual(1);
});

test('a variant is added on its own line', function () {
    $user = User::factory()->create();
    $original = makeCard();
    $variant = makeCard(['original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);

    addCopies($user, $variant->id)->assertOk();

    expect(CollectionCard::sole()->card_id)->toBe($variant->id);
});

// ---------------------------------------------------------------- piano 32: i desideri escono con la collezione

test('adding a variant to the collection removes the whole wish of the original card', function () {
    $user = User::factory()->create();
    $original = makeCard();
    $variant = makeCard(['original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $original->id, 'quantity' => 3]);

    $this->actingAs($user)->postJson(route('collection.add'), ['card_id' => $variant->id])
        ->assertOk()->assertJson(['wishlist_removed' => true]);

    expect(WishlistCard::count())->toBe(0);
});

test('adding the original removes the wish and a card that was not wished reports it', function () {
    $user = User::factory()->create();
    $wished = makeCard();
    $other = makeCard();
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $wished->id, 'quantity' => 1]);

    $this->actingAs($user)->postJson(route('collection.add'), ['card_id' => $other->id])
        ->assertOk()->assertJson(['wishlist_removed' => false]);
    expect(WishlistCard::count())->toBe(1);

    $this->actingAs($user)->postJson(route('collection.add'), ['card_id' => $wished->id])
        ->assertOk()->assertJson(['wishlist_removed' => true]);
    expect(WishlistCard::count())->toBe(0);
});

test('setting the collection to 0 keeps the wish, setting it to 3 removes it', function () {
    $user = User::factory()->create();
    $card = makeCard();
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 2]);

    $this->actingAs($user)->patchJson(route('collection.update'), ['card_id' => $card->id, 'quantity' => 0])
        ->assertOk()->assertJson(['wishlist_removed' => false]);
    expect(WishlistCard::count())->toBe(1);

    $this->actingAs($user)->patchJson(route('collection.update'), ['card_id' => $card->id, 'quantity' => 3])
        ->assertOk()->assertJson(['wishlist_removed' => true]);
    expect(WishlistCard::count())->toBe(0);
});

test('the wishes of other users stay when someone buys the card', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $card = makeCard();
    WishlistCard::create(['user_id' => $bob->id, 'card_id' => $card->id, 'quantity' => 1]);

    $this->actingAs($alice)->postJson(route('collection.add'), ['card_id' => $card->id])
        ->assertOk()->assertJson(['wishlist_removed' => false]);

    expect(WishlistCard::where('user_id', $bob->id)->count())->toBe(1);
});
