<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('verification.notice', absolute: false));
});

// ---------------------------------------------------------------- piano 38: opzioni avanzate

function register(array $options = []): User
{
    test()->post('/register', $options + [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    return User::sole();
}

test('without advanced options nothing is wished', function () {
    makeCard();
    $user = register(['wish_cards' => 3, 'wish_leaders_bases' => 3]);

    expect($user->wishlistCards()->count())->toBe(0)
        ->and($user->only('wish_new_cards', 'wish_new_leaders_bases'))->toEqual(['wish_new_cards' => 0, 'wish_new_leaders_bases' => 0]);
});

test('existing cards only fills the wishlist and leaves the future off', function () {
    makeCard();
    $user = register(['wish_existing' => '1', 'wish_cards' => 3, 'wish_leaders_bases' => 1]);

    expect($user->wishlistCards()->sole()->quantity)->toEqual(3)
        ->and($user->wish_new_cards)->toBe(0);
});

test('future cards only saves the numbers without filling', function () {
    makeCard();
    $user = register(['wish_future' => '1', 'wish_cards' => 2, 'wish_leaders_bases' => 1]);

    expect($user->wishlistCards()->count())->toBe(0)
        ->and($user->only('wish_new_cards', 'wish_new_leaders_bases'))->toEqual(['wish_new_cards' => 2, 'wish_new_leaders_bases' => 1]);
});

test('both options together', function () {
    makeCard();
    $user = register(['wish_existing' => '1', 'wish_future' => '1', 'wish_cards' => 2, 'wish_leaders_bases' => 1]);

    expect($user->wishlistCards()->sole()->quantity)->toEqual(2)
        ->and($user->wish_new_cards)->toBe(2);
});
