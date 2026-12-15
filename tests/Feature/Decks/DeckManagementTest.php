<?php

use App\Models\CardLoan;
use App\Models\CollectionCard;
use App\Models\Deck;
use App\Models\User;
use App\Services\DeckGapCalculator;

/**
 * Owner with a deck in two linked versions
 * Proprietario con un mazzo in due versioni collegate
 */
function twoVersions(array $cards = [], array $attributes = []): array
{
    $user = User::factory()->create(['name' => 'alice']);
    $v1 = makeDeck($user, $cards, $attributes + ['name' => 'sabine']);
    $v2 = makeDeck($user, $cards, ['name' => 'sabine', 'version' => 2, 'previous_version_id' => $v1->id]);

    return [$user, $v1, $v2];
}

// ---------------------------------------------------------------- mazzo assemblato

test('a new version takes over the assembled flag', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $v1 = makeDeck($user, [[makeCard(), 2]], ['name' => 'sabine', 'assembled' => true]);

    $this->actingAs($user)->post(route('decks.create-version', [$user->name, 'sabine']))->assertRedirect();

    expect($v1->fresh()->assembled)->toBeFalse()
        ->and(Deck::where('version', 2)->sole()->assembled)->toBeTrue();
});

test('other versions of the same deck do not hold its cards', function () {
    $card = makeCard();
    [$user, $v1, $v2] = twoVersions([[$card, 2]], ['assembled' => true]);
    CollectionCard::create(['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => 2]);

    $gap = app(DeckGapCalculator::class)->forDeck($v2, $user);

    expect($gap['reservedElsewhere'])->toBe([])
        ->and($gap['otherDecks'])->toBe([])
        ->and($gap['present'])->toBe([$card->id => 2]);
});

test('the migration moves the assembled flag to the latest version', function () {
    [, $v1, $v2] = twoVersions([], ['assembled' => true]);

    (require database_path('migrations/2026_12_14_230000_move_assembled_to_latest_deck_version.php'))->up();

    expect($v1->fresh()->assembled)->toBeFalse()
        ->and($v2->fresh()->assembled)->toBeTrue();
});

// ---------------------------------------------------------------- impostazioni

test('renaming and hiding a deck apply to every version, the format to the latest', function () {
    [$user, $v1, $v2] = twoVersions();

    $this->actingAs($user)
        ->patch(route('decks.update', [$user->name, 'sabine']), ['name' => 'nuovo nome', 'format' => 'eternal', 'is_public' => '0'])
        ->assertRedirect(route('decks.edit', [$user->name, 'nuovo nome']));

    expect([$v1->fresh()->name, $v2->fresh()->name])->toBe(['nuovo nome', 'nuovo nome'])
        ->and([$v1->fresh()->is_public, $v2->fresh()->is_public])->toBe([false, false])
        ->and($v1->fresh()->format->value)->toBe('premier')
        ->and($v2->fresh()->format->value)->toBe('eternal');

    $this->get(route('decks.edit', [$user->name, 'nuovo nome']))->assertOk()->assertSee('Elimina mazzo');
});

test('settings can be saved without changing the name', function () {
    [$user] = twoVersions();

    $this->actingAs($user)
        ->patch(route('decks.update', [$user->name, 'sabine']), ['name' => 'sabine', 'format' => 'premier', 'is_public' => '1'])
        ->assertSessionHasNoErrors();
});

test('a name already used or unusable in an address is rejected', function (string $name) {
    [$user, $v1] = twoVersions();
    makeDeck($user, [], ['name' => 'occupato']);

    $this->actingAs($user)
        ->patch(route('decks.update', [$user->name, 'sabine']), ['name' => $name, 'format' => 'premier', 'is_public' => '1'])
        ->assertSessionHasErrorsIn('settings', 'name');

    expect($v1->fresh()->name)->toBe('sabine');
})->with(['occupato', 'a/b', 'a?b', 'a#b', 'a\\b']);

test('a new deck cannot have a name that breaks addresses', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('decks.store'), ['name' => 'a/b', 'format' => 'premier'])
        ->assertSessionHasErrors('name');
});

// ---------------------------------------------------------------- eliminazione

test('deleting a deck removes all its versions and loans, nothing else', function () {
    $card = makeCard();
    [$user, , $v2] = twoVersions([[$card, 1]]);
    $other = makeDeck($user, [[$card, 1]], ['name' => 'altro']);
    makeLoan($user, $card, 'Luca', 1, $v2);
    makeLoan($user, $card, 'Luca', 1, $other);

    $this->actingAs($user)
        ->delete(route('decks.destroy', [$user->name, 'sabine']))
        ->assertRedirect(route('decks.index'));

    expect(Deck::pluck('name')->all())->toBe(['altro'])
        ->and(CardLoan::pluck('deck_id')->all())->toBe([$other->id]);
});

test('other users cannot change or delete a deck', function () {
    [$user] = twoVersions();
    $this->actingAs(User::factory()->create());

    $this->patch(route('decks.update', [$user->name, 'sabine']), ['name' => 'x', 'format' => 'premier', 'is_public' => '1'])->assertForbidden();
    $this->delete(route('decks.destroy', [$user->name, 'sabine']))->assertForbidden();

    expect(Deck::count())->toBe(2);
});
