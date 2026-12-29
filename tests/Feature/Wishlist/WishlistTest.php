<?php

use App\Models\CollectionCard;
use App\Models\User;
use App\Models\WishlistCard;

function adjustWish(User $user, string $cardId, mixed $delta)
{
    return test()->actingAs($user)->patchJson(route('wishlist.adjust'), ['card_id' => $cardId, 'delta' => $delta]);
}

test('guests are refused', function () {
    $card = makeCard();

    $this->patchJson(route('wishlist.adjust'), ['card_id' => $card->id, 'delta' => 1])->assertUnauthorized();
    $this->get(route('wishlist.index'))->assertRedirect(route('login'));
    expect(WishlistCard::count())->toBe(0);
});

test('the delta adds, lowers and at zero deletes the row', function () {
    $user = User::factory()->create();
    $card = makeCard();

    adjustWish($user, $card->id, 2)->assertOk()->assertJson(['status' => 'ok', 'card_id' => $card->id, 'quantity' => 2]);
    adjustWish($user, $card->id, 1)->assertOk()->assertJson(['quantity' => 3]);
    adjustWish($user, $card->id, -1)->assertOk()->assertJson(['quantity' => 2]);
    expect(WishlistCard::sole()->quantity)->toEqual(2);

    adjustWish($user, $card->id, -9)->assertOk()->assertJson(['quantity' => 0]);
    expect(WishlistCard::count())->toBe(0);
    adjustWish($user, $card->id, -1)->assertOk()->assertJson(['quantity' => 0]);
    expect(WishlistCard::count())->toBe(0);
});

test('the quantity is capped at 65535', function () {
    $user = User::factory()->create();
    $card = makeCard();

    adjustWish($user, $card->id, 65535)->assertOk();
    adjustWish($user, $card->id, 10)->assertOk()->assertJson(['quantity' => 65535]);
});

test('a variant, an unknown card and a bad delta are refused', function () {
    $user = User::factory()->create();
    $original = makeCard();
    $variant = makeCard(['original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);

    adjustWish($user, $variant->id, 1)->assertUnprocessable();
    adjustWish($user, 'non-esiste', 1)->assertUnprocessable();
    adjustWish($user, $original->id, 0)->assertUnprocessable();
    adjustWish($user, $original->id, 'abc')->assertUnprocessable();
    expect(WishlistCard::count())->toBe(0);
});

test('the wishlists of different users are separate', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $card = makeCard();

    adjustWish($alice, $card->id, 2);
    adjustWish($bob, $card->id, 1);
    adjustWish($bob, $card->id, -1);

    expect(WishlistCard::where('user_id', $alice->id)->sole()->quantity)->toEqual(2)
        ->and(WishlistCard::where('user_id', $bob->id)->count())->toBe(0);
});

test('the page shows only the cards of the logged user, with the quantity', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $mine = makeCard(['name' => 'Mia Carta']);
    $theirs = makeCard(['name' => 'Carta Di Bob']);
    WishlistCard::create(['user_id' => $alice->id, 'card_id' => $mine->id, 'quantity' => 3]);
    WishlistCard::create(['user_id' => $bob->id, 'card_id' => $theirs->id, 'quantity' => 1]);

    $response = $this->actingAs($alice)->get(route('wishlist.index'))->assertOk();

    expect($response->viewData('cards')->pluck('name')->all())->toBe(['Mia Carta'])
        ->and($response->viewData('wishes')[$mine->id])->toEqual(3);
    $response->assertSee('Desiderate:')->assertDontSee('Carta Di Bob');
});

test('an empty wishlist says so', function () {
    $this->actingAs(User::factory()->create())->get(route('wishlist.index'))
        ->assertOk()
        ->assertSee('La lista desideri è vuota.');
});

test('the lines to copy use the same format as the missing list, with leading zeros', function () {
    $user = User::factory()->create();
    $low = makeCard(['expansion' => 'SOR', 'number' => 7, 'name' => 'Sette', 'title' => 'Il Titolo', 'rarity' => 'Rara']);
    makeCard(['expansion' => 'SOR', 'number' => 252, 'name' => 'Ultima']); // il numero più alto del set decide le cifre: 3
    $noTitle = makeCard(['expansion' => 'SOR', 'number' => 30, 'name' => 'Senza titolo', 'rarity' => 'Comune']);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $low->id, 'quantity' => 2]);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $noTitle->id, 'quantity' => 1]);

    $rows = $this->actingAs($user)->get(route('wishlist.index', ['ordine' => 'espansione']))->assertOk()->viewData('exportRows');

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toMatchArray(['expansion' => 'SOR', 'number' => '007', 'name' => 'Sette', 'title' => 'Il Titolo', 'rarity' => 'Rara', 'quantity' => 2])
        ->and($rows[1])->toMatchArray(['number' => '030', 'name' => 'Senza titolo', 'title' => null, 'quantity' => 1]);
});

test('the buyable variants of a wished card are offered', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $variant = makeCard(['original_card_id' => $card->id, 'variant_type' => 'Hyperspace']);
    WishlistCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 1]);

    $response = $this->actingAs($user)->get(route('wishlist.index'))->assertOk();

    expect($response->viewData('variants')[$card->id]->pluck('id')->all())->toBe([$variant->id]);
    $response->assertSee('Hyperspace');
});

test('the card page offers the wishlist button and shows the wished quantity', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $url = route('cards.show', [$card->expansion, $card->number]);

    $this->get($url)->assertOk()->assertDontSee('Aggiungi ai desideri');
    $this->actingAs($user)->get($url)->assertOk()->assertSee('Aggiungi ai desideri');

    WishlistCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 2]);
    $this->actingAs($user)->get($url)->assertOk()->assertSee('Desiderata ×2')->assertDontSee('Aggiungi ai desideri');
});

test('the navigation links to the wishlist only for logged users', function () {
    $this->get(route('cards.index'))->assertOk()->assertDontSee(route('wishlist.index'));
    $this->actingAs(User::factory()->create())->get(route('cards.index'))->assertOk()->assertSee(route('wishlist.index'));
});

test('the page is split by 24 but the list to copy has every wish', function () {
    $user = User::factory()->create();
    foreach (range(1, 30) as $i) {
        WishlistCard::create(['user_id' => $user->id, 'card_id' => makeCard()->id, 'quantity' => 1]);
    }

    $first = $this->actingAs($user)->get(route('wishlist.index'))->assertOk();
    expect($first->viewData('cards')->count())->toBe(24)
        ->and($first->viewData('exportRows'))->toHaveCount(30);

    expect($this->get(route('wishlist.index', ['page' => 2]))->assertOk()->viewData('cards')->count())->toBe(6);
    $this->get(route('wishlist.index', ['page' => 9]))->assertRedirect(route('wishlist.index', ['page' => 2]));
});

// ---------------------------------------------------------------- piano 36: dalle carte mancanti di un mazzo

function wishFromDeck(int $deckId, array $choices = [])
{
    return test()->postJson(route('wishlist.from-deck'), $choices + ['deck_id' => $deckId, 'include_proxy' => true, 'include_reserved' => false, 'include_loaned' => true]);
}

test('the missing cards of a deck go to the wishlist once, using the collection of the viewer', function () {
    [$owner, $viewer] = User::factory()->count(2)->create();
    $card = makeCard();
    $deck = makeDeck($owner, [[$card, 3]]);
    CollectionCard::create(['user_id' => $viewer->id, 'card_id' => $card->id, 'quantity' => 1]);
    CollectionCard::create(['user_id' => $owner->id, 'card_id' => $card->id, 'quantity' => 3]);

    $this->actingAs($viewer);
    wishFromDeck($deck->id)->assertOk()->assertJson(['changed' => 1]);
    wishFromDeck($deck->id)->assertOk()->assertJson(['changed' => 0]);

    expect(WishlistCard::sole()->only('user_id', 'quantity'))->toEqual(['user_id' => $viewer->id, 'quantity' => 2]);
    $this->get(route('decks.gap', [$owner->name, $deck->name]))->assertOk()->assertSee('Aggiungi ai desideri');
});

test('guests and private decks of others are refused', function () {
    $owner = User::factory()->create();
    $deck = makeDeck($owner, [[makeCard(), 1]], ['is_public' => false]);

    wishFromDeck($deck->id)->assertUnauthorized();
    $this->actingAs(User::factory()->create());
    wishFromDeck($deck->id)->assertForbidden();
    expect(WishlistCard::count())->toBe(0);
});

// ---------------------------------------------------------------- piano 37: completa la collezione

test('the fill form completes the wishlist and validates the numbers', function () {
    $card = makeCard();

    $this->post(route('wishlist.fill'), ['copie' => 3, 'copie_leader_basi' => 3])->assertRedirect(route('login'));

    $this->actingAs($user = User::factory()->create());
    $this->post(route('wishlist.fill'), ['copie' => 100, 'copie_leader_basi' => -1])->assertSessionHasErrors(['copie', 'copie_leader_basi']);
    $this->post(route('wishlist.fill'), ['copie' => 3, 'copie_leader_basi' => 1])->assertRedirect(route('wishlist.index'));

    expect($user->wishlistCards()->sole()->only('card_id', 'quantity'))->toEqual(['card_id' => $card->id, 'quantity' => 3]);
    $this->get(route('wishlist.index'))->assertOk()->assertSee('Completa la collezione');
});
