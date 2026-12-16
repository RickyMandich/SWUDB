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

// ---------------------------------------------------------------- piani 32 e 34: i desideri scendono con la collezione

test('buying a copy, even of a variant, lowers the wish of the original by one', function () {
    $user = User::factory()->create();
    $original = makeCard();
    $variant = makeCard(['original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $original->id, 'quantity' => 3]);

    addCopies($user, $variant->id)->assertOk()->assertJson(['wishlist_removed' => false, 'wishlist_quantity' => 2]);
    addCopies($user, $original->id)->assertOk()->assertJson(['wishlist_quantity' => 1]);

    expect(WishlistCard::sole()->quantity)->toEqual(1);
});

test('buying more copies than wished removes the row, a card that was not wished reports nothing', function () {
    $user = User::factory()->create();
    $wished = makeCard();
    $other = makeCard();
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $wished->id, 'quantity' => 2]);

    addCopies($user, $other->id)->assertOk()->assertJson(['wishlist_removed' => false, 'wishlist_quantity' => null]);
    addCopies($user, $wished->id, 5)->assertOk()->assertJson(['wishlist_removed' => true, 'wishlist_quantity' => 0]);

    expect(WishlistCard::count())->toBe(0);
});

test('only the copies really added count, up to the maximum of the column', function () {
    $user = User::factory()->create();
    $card = makeCard();
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 65534]);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 3]);

    addCopies($user, $card->id, 10)->assertOk()->assertJson(['wishlist_quantity' => 2]);
});

test('setting the collection lowers the wish only by the extra copies', function () {
    $user = User::factory()->create();
    $card = makeCard();
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 1]);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 5]);

    setQuantity($user, $card->id, 3)->assertOk()->assertJson(['wishlist_quantity' => 3]);
    setQuantity($user, $card->id, 1)->assertOk()->assertJson(['wishlist_quantity' => null]);
    setQuantity($user, $card->id, 0)->assertOk()->assertJson(['wishlist_quantity' => null]);

    expect(WishlistCard::sole()->quantity)->toEqual(3);
});

test('the wishes of other users stay when someone buys the card', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $card = makeCard();
    WishlistCard::create(['user_id' => $bob->id, 'card_id' => $card->id, 'quantity' => 1]);

    addCopies($alice, $card->id)->assertOk()->assertJson(['wishlist_removed' => false]);

    expect(WishlistCard::where('user_id', $bob->id)->count())->toBe(1);
});

// ---------------------------------------------------------------- piano 33: stato e completamento dei set

/**
 * Names of the cards shown by /collezione with the given query string
 * Nomi delle carte mostrate da /collezione con la query indicata
 */
function collectionNames(User $user, array $query = []): array
{
    return test()->actingAs($user)->get(route('collection.index', $query))->assertOk()->viewData('cards')->pluck('name')->sort()->values()->all();
}

test('stato=possedute shows the originals owned, even through a variant, and no variants', function () {
    $user = User::factory()->create();
    $direct = makeCard(['name' => 'Diretta']);
    $viaVariant = makeCard(['name' => 'Tramite variante']);
    $variant = makeCard(['name' => 'Variante', 'original_card_id' => $viaVariant->id, 'variant_type' => 'Hyperspace']);
    makeCard(['name' => 'Non posseduta']);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $direct->id, 'quantity' => 1]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $variant->id, 'quantity' => 2]);

    expect(collectionNames($user, ['stato' => 'possedute']))->toBe(['Diretta', 'Tramite variante']);
});

test('stato=mancanti is the opposite and also leaves the variants out', function () {
    $user = User::factory()->create();
    $direct = makeCard(['name' => 'Diretta']);
    $viaVariant = makeCard(['name' => 'Tramite variante']);
    $variant = makeCard(['name' => 'Variante', 'original_card_id' => $viaVariant->id, 'variant_type' => 'Hyperspace']);
    makeCard(['name' => 'Non posseduta']);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $direct->id, 'quantity' => 1]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $variant->id, 'quantity' => 2]);

    expect(collectionNames($user, ['stato' => 'mancanti']))->toBe(['Non posseduta']);
});

test('without stato, or with an unknown one, every card is shown as before, variants included', function () {
    $user = User::factory()->create();
    $original = makeCard(['name' => 'Originale']);
    makeCard(['name' => 'Variante', 'original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);

    expect(collectionNames($user))->toBe(['Originale', 'Variante'])
        ->and(collectionNames($user, ['stato' => 'tutte']))->toBe(['Originale', 'Variante'])
        ->and(collectionNames($user, ['stato' => 'inventato']))->toBe(['Originale', 'Variante']);
});

test('the other user owned cards do not count for stato', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $card = makeCard(['name' => 'Di Bob']);
    CollectionCard::create(['user_id' => $bob->id, 'card_id' => $card->id, 'quantity' => 1]);

    expect(collectionNames($alice, ['stato' => 'mancanti']))->toBe(['Di Bob'])
        ->and(collectionNames($alice, ['stato' => 'possedute']))->toBe([]);
});

test('stato combines with the other filters and is kept in the links', function () {
    $user = User::factory()->create();
    makeCard(['name' => 'Rara mancante', 'rarity' => 'Rara']);
    makeCard(['name' => 'Comune mancante', 'rarity' => 'Comune']);

    expect(collectionNames($user, ['stato' => 'mancanti', 'rarita' => ['Rara']]))->toBe(['Rara mancante']);
    $this->actingAs($user)->get(route('collection.index', ['stato' => 'mancanti']))
        ->assertSee('stato=possedute', false)
        ->assertSee('Completamento dei set');
});

test('the sets page is refused to guests and shows the numbers', function () {
    $this->get(route('collection.sets'))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $a = makeCard(['expansion' => 'SOR']);
    makeCard(['expansion' => 'SOR']);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $a->id, 'quantity' => 1]);

    $response = $this->actingAs($user)->get(route('collection.sets'))->assertOk();

    expect($response->viewData('sets')->first())->toMatchArray(['set' => 'SOR', 'total' => 2, 'owned' => 1, 'missing' => 1])
        ->and($response->viewData('total'))->toBe(2)
        ->and($response->viewData('owned'))->toBe(1)
        ->and($response->viewData('percent'))->toBe(50.0);
    $response->assertSee('50,0%')->assertSee('Vedi le mancanti');
});

test('the missing link of a set opens the collection on the missing cards of that set', function () {
    $user = User::factory()->create();
    makeCard(['expansion' => 'SOR', 'name' => 'In SOR']);
    makeCard(['expansion' => 'LAW', 'name' => 'In LAW']);

    expect(collectionNames($user, ['espansioni' => ['SOR'], 'stato' => 'mancanti']))->toBe(['In SOR']);
    $this->actingAs($user)->get(route('collection.sets'))
        ->assertSee(route('collection.index', ['espansioni' => ['SOR'], 'stato' => 'mancanti']));
});

// ---------------------------------------------------------------- piano 35: desideri dalla collezione

test('the collection shows the wished copies of the logged user, also on the variants', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    $original = makeCard();
    makeCard(['original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);
    WishlistCard::create(['user_id' => $alice->id, 'card_id' => $original->id, 'quantity' => 2]);
    WishlistCard::create(['user_id' => $bob->id, 'card_id' => $original->id, 'quantity' => 7]);

    $response = $this->actingAs($alice)->get(route('collection.index'))->assertOk();

    expect($response->viewData('wishes')->all())->toEqual([$original->id => 2]);
    expect(substr_count($response->getContent(), 'data-wish-count="'.$original->id.'">2</strong>'))->toBe(2);
});
