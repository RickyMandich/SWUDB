<?php

use App\Models\CardLoan;
use App\Models\User;

function storeLoan(User $user, string $cardId, array $data = [])
{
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
