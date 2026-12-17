<?php

use App\Models\CardLoan;
use App\Models\Deck;
use App\Models\User;

/**
 * Posts a loan; without a `deck_id` it uses (and creates if needed) a deck of the user
 * Registra un prestito; senza `deck_id` usa (e crea se serve) un mazzo dell'utente
 */
function storeLoan(User $user, string $cardId, array $data = [])
{
    if (! array_key_exists('deck_id', $data)) {
        $data['deck_id'] = (Deck::where('user_id', $user->id)->first() ?? makeDeck($user))->id;
    }

    return test()->actingAs($user)->postJson(route('loans.store'), ['card_id' => $cardId] + $data);
}

test('guests cannot record or give back loans', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $loan = makeLoan($user, $card);

    $this->postJson(route('loans.store'), ['card_id' => $card->id, 'lender_name' => 'Anna'])->assertUnauthorized();
    $this->deleteJson(route('loans.destroy', $loan))->assertUnauthorized();

    expect(CardLoan::count())->toBe(1);
});

test('a loan is created with the lender name and one copy by default', function () {
    $user = User::factory()->create();
    $card = makeCard();

    storeLoan($user, $card->id, ['lender_name' => 'Luca'])
        ->assertOk()->assertJson(['status' => 'ok', 'card_id' => $card->id, 'quantity' => 1]);

    $loan = CardLoan::sole();
    expect($loan->user_id)->toBe($user->id)
        ->and($loan->card_id)->toBe($card->id)
        ->and($loan->lender_name)->toBe('Luca')
        ->and($loan->quantity)->toEqual(1);
});

test('a second loan of the same card from the same person sums to the existing line', function () {
    $user = User::factory()->create();
    $card = makeCard();

    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'quantity' => 2])->assertOk()->assertJson(['quantity' => 2]);
    storeLoan($user, $card->id, ['lender_name' => 'Luca'])->assertOk()->assertJson(['quantity' => 3]);

    expect(CardLoan::sole()->quantity)->toEqual(3);
});

test('the loan is recorded for the deck it is sent with', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]]);

    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'deck_id' => $deck->id])
        ->assertOk()->assertJson(['deck_id' => $deck->id]);

    expect(CardLoan::sole()->deck_id)->toBe($deck->id)
        ->and($deck->cardLoans)->toHaveCount(1);
});

test('the same card from the same person is a separate line for each deck', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $first = makeDeck($user, [[$card, 1]], ['name' => 'Primo']);
    $second = makeDeck($user, [[$card, 1]], ['name' => 'Secondo']);

    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'deck_id' => $first->id])->assertOk()->assertJson(['quantity' => 1]);
    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'deck_id' => $second->id])->assertOk()->assertJson(['quantity' => 1]);
    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'deck_id' => $second->id])->assertOk()->assertJson(['quantity' => 2]);

    expect(CardLoan::count())->toBe(2)
        ->and(CardLoan::where('deck_id', $first->id)->sole()->quantity)->toEqual(1)
        ->and(CardLoan::where('deck_id', $second->id)->sole()->quantity)->toEqual(2);
});

test('the deck is required and must exist', function () {
    $user = User::factory()->create();
    $card = makeCard();

    test()->actingAs($user)->postJson(route('loans.store'), ['card_id' => $card->id, 'lender_name' => 'Luca'])->assertUnprocessable();
    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'deck_id' => 9999])->assertUnprocessable();

    expect(CardLoan::count())->toBe(0);
});

test('a loan can be recorded on a public deck of another user but not on a private one', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    $card = makeCard();
    $public = makeDeck($alice, [[$card, 1]], ['name' => 'Pubblico', 'is_public' => true]);
    $private = makeDeck($alice, [[$card, 1]], ['name' => 'Privato', 'is_public' => false]);

    storeLoan($bob, $card->id, ['lender_name' => 'Luca', 'deck_id' => $public->id])->assertOk();
    storeLoan($bob, $card->id, ['lender_name' => 'Luca', 'deck_id' => $private->id])->assertForbidden();

    expect(CardLoan::sole()->user_id)->toBe($bob->id);
});

test('a new version of the deck takes the loans of its author', function () {
    $user = User::factory()->create(['name' => 'autore']);
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 1]], ['name' => 'mazzo-versioni']);
    $loan = makeLoan($user, $card, 'Luca', 2, $deck);
    $viewerLoan = makeLoan(User::factory()->create(), $card, 'Anna', 1, $deck);

    $this->actingAs($user)->post(route('decks.create-version', [$user->name, $deck->name]))->assertRedirect();

    $newVersion = Deck::where('user_id', $user->id)->where('version', 2)->sole();
    expect($loan->fresh()->deck_id)->toBe($newVersion->id)
        ->and($viewerLoan->fresh()->deck_id)->toBe($deck->id);
});

test('the same card borrowed from two people has two lines', function () {
    $user = User::factory()->create();
    $card = makeCard();

    storeLoan($user, $card->id, ['lender_name' => 'Luca'])->assertOk();
    storeLoan($user, $card->id, ['lender_name' => 'Anna'])->assertOk();

    expect(CardLoan::count())->toBe(2)
        ->and(CardLoan::pluck('lender_name')->sort()->values()->all())->toBe(['Anna', 'Luca']);
});

test('the sum stops at the maximum of the column', function () {
    $user = User::factory()->create();
    $card = makeCard();

    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'quantity' => 65535])->assertOk();
    storeLoan($user, $card->id, ['lender_name' => 'Luca', 'quantity' => 5])->assertOk()->assertJson(['quantity' => 65535]);

    expect(CardLoan::sole()->quantity)->toEqual(65535);
});

test('the lender name is required and spaces at the sides are removed', function () {
    $user = User::factory()->create();
    $card = makeCard();

    storeLoan($user, $card->id)->assertUnprocessable();
    storeLoan($user, $card->id, ['lender_name' => ''])->assertUnprocessable();
    storeLoan($user, $card->id, ['lender_name' => '   '])->assertUnprocessable();

    expect(CardLoan::count())->toBe(0);

    storeLoan($user, $card->id, ['lender_name' => '  Luca  '])->assertOk();

    expect(CardLoan::sole()->lender_name)->toBe('Luca');
});

test('the lender name has a maximum of 100 characters', function () {
    $user = User::factory()->create();
    $card = makeCard();

    storeLoan($user, $card->id, ['lender_name' => str_repeat('a', 101)])->assertUnprocessable();
    expect(CardLoan::count())->toBe(0);

    storeLoan($user, $card->id, ['lender_name' => str_repeat('a', 100)])->assertOk();
    expect(CardLoan::count())->toBe(1);
});

test('invalid quantities are refused', function (mixed $quantity) {
    storeLoan(User::factory()->create(), makeCard()->id, ['lender_name' => 'Luca', 'quantity' => $quantity])->assertUnprocessable();

    expect(CardLoan::count())->toBe(0);
})->with([0, -1, 65536, 'tre', 1.5]);

test('only original cards can be loaned', function () {
    $user = User::factory()->create();
    $original = makeCard();
    $variant = makeCard(['original_card_id' => $original->id, 'variant_type' => 'Hyperspace']);

    storeLoan($user, $variant->id, ['lender_name' => 'Luca'])->assertUnprocessable();
    storeLoan($user, 'XXX999', ['lender_name' => 'Luca'])->assertUnprocessable();

    expect(CardLoan::count())->toBe(0);
});

test('each user records loans only on their own account', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    $card = makeCard();

    storeLoan($alice, $card->id, ['lender_name' => 'Luca', 'quantity' => 2])->assertOk();
    storeLoan($bob, $card->id, ['lender_name' => 'Luca'])->assertOk()->assertJson(['quantity' => 1]);

    expect(CardLoan::where('user_id', $alice->id)->sole()->quantity)->toEqual(2)
        ->and(CardLoan::where('user_id', $bob->id)->sole()->quantity)->toEqual(1);
});

test('giving the cards back deletes the whole line', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $loan = makeLoan($user, $card, 'Luca', 3);
    $other = makeLoan($user, $card, 'Anna', 1);

    $this->actingAs($user)->deleteJson(route('loans.destroy', $loan))->assertOk()->assertJson(['status' => 'ok']);

    expect(CardLoan::sole()->id)->toBe($other->id);
});

test('nobody can give back the loan of another user', function () {
    [$alice, $bob] = User::factory()->count(2)->create();
    $loan = makeLoan($alice, makeCard());

    $this->actingAs($bob)->deleteJson(route('loans.destroy', $loan))->assertForbidden();

    expect(CardLoan::count())->toBe(1);
});

test('giving back a loan that does not exist is a 404', function () {
    $this->actingAs(User::factory()->create())->deleteJson(route('loans.destroy', 999))->assertNotFound();
});

test('the loans of a user are reachable from the user model', function () {
    $user = User::factory()->create();
    $card = makeCard();
    makeLoan($user, $card);
    makeLoan(User::factory()->create(), $card);

    expect($user->cardLoans)->toHaveCount(1);
});

test('giving back everything from one person only touches that deck and that user', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 2]]);
    $otherDeck = makeDeck($user, [[$card, 1]], ['name' => 'altro-mazzo']);

    makeLoan($user, $card, 'Luca', 2, $deck);
    $anna = makeLoan($user, $card, 'Anna', 1, $deck);
    $elsewhere = makeLoan($user, $card, 'Luca', 1, $otherDeck);
    $notMine = makeLoan(User::factory()->create(), $card, 'Luca', 1, $deck);

    $this->actingAs($user)
        ->deleteJson(route('loans.destroy-lender'), ['deck_id' => $deck->id, 'lender_name' => 'Luca'])
        ->assertOk()
        ->assertJson(['deleted' => 1]);

    expect(CardLoan::pluck('id')->sort()->values()->all())->toBe([$anna->id, $elsewhere->id, $notMine->id]);
});
