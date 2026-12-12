<?php

use App\Models\Deck;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
    $this->admin = User::factory()->create(['name' => 'capo']);
    $this->admin->assignRole('admin');
});

test('a user without the permission cannot see the user management', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden();
});

test('the list can be searched by name or email and filtered by role', function () {
    User::factory()->create(['name' => 'Zelda', 'email' => 'principessa@example.com']);

    $byEmail = $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'principessa']))->assertOk();
    expect($byEmail->viewData('users')->pluck('name')->all())->toBe(['Zelda']);

    $byRole = $this->actingAs($this->admin)->get(route('admin.users.index', ['ruolo' => 'admin']))->assertOk();
    expect($byRole->viewData('users')->pluck('name')->all())->toBe(['capo']);
});

test('a created user receives the invitation and is not verified yet', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), ['name' => 'nuovo', 'email' => 'nuovo@example.com'])
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'nuovo@example.com')->sole();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, UserInvitationNotification::class);
});

test('choosing the password from the invitation verifies the email', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), ['name' => 'nuovo', 'email' => 'nuovo@example.com']);
    $user = User::where('email', 'nuovo@example.com')->sole();
    $token = Notification::sent($user, UserInvitationNotification::class)->first()->token;
    auth()->logout();

    $this->post(route('password.store'), [
        'token' => $token, 'email' => $user->email, 'password' => 'una-password-lunga', 'password_confirmation' => 'una-password-lunga',
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});

test('the name must be unique, also at registration', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), ['name' => 'capo', 'email' => 'altro@example.com'])
        ->assertSessionHasErrors('name');
    auth()->logout();

    $this->post('/register', [
        'name' => 'capo', 'email' => 'altro@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ])->assertSessionHasErrors('name');
});

test('changing the email asks for a new verification', function () {
    $user = User::factory()->create(['name' => 'mario']);

    $this->actingAs($this->admin)->patch(route('admin.users.details', $user), ['name' => 'mario', 'email' => 'nuova@example.com'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('nuova@example.com')
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('the admin can send the password reset and mark the email as verified', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($this->admin)->post(route('admin.users.password-reset', $user))->assertRedirect();
    Notification::assertSentTo($user, ResetPassword::class);

    $this->actingAs($this->admin)->patch(route('admin.users.verification.mark', $user))->assertRedirect();
    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});

test('deleting a user deletes the decks too', function () {
    $user = User::factory()->create();
    makeDeck($user);

    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));

    expect(User::find($user->id))->toBeNull()
        ->and(Deck::count())->toBe(0);
});

test('the admin cannot delete himself or drop his own admin role', function () {
    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('delete');
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [])->assertSessionHasErrors('roles');

    expect($this->admin->refresh()->hasRole('admin'))->toBeTrue();
});

test('a manager who is not admin can save himself but cannot remove the last admin', function () {
    $manager = User::factory()->create();
    $manager->givePermissionTo('users.manage');

    $this->actingAs($manager)->put(route('admin.users.update', $manager), ['permissions' => ['users.manage']])
        ->assertSessionHasNoErrors();
    $this->actingAs($manager)->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('delete');
    $this->actingAs($manager)->put(route('admin.users.update', $this->admin), [])->assertSessionHasErrors('roles');
});

test('the user page shows the actions', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($this->admin)->get(route('admin.users.edit', $user))->assertOk()
        ->assertSee('Invia reset password')
        ->assertSee('Segna come verificata')
        ->assertSee('Elimina utente');
    $this->actingAs($this->admin)->get(route('admin.users.create'))->assertOk()->assertSee('Crea e invita');
});
