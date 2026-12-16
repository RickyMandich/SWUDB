<?php

use App\Models\Deck;
use App\Models\User;

/**
 * Public deck with a leader, for the list filters
 * Mazzo pubblico con un leader, per i filtri della lista
 */
function listDeck(User $user, string $name, string $leaderName = 'Luke Skywalker', string $leaderTitle = 'Faithful Friend', array $attributes = []): Deck
{
    $leader = makeCard(['type' => 'Leader', 'name' => $leaderName, 'title' => $leaderTitle, 'unique_card' => true]);

    return makeDeck($user, [[$leader, 1]], $attributes + ['name' => $name]);
}

test('the list filters by deck name', function () {
    $user = User::factory()->create(['name' => 'alice']);
    listDeck($user, 'sabine-aggro');
    listDeck($user, 'luke-controllo');

    $names = $this->get(route('decks.index', ['cerca' => 'aggro']))->assertOk()->viewData('decks')->pluck('name')->all();

    expect($names)->toBe(['sabine-aggro']);
});

test('the list filters by leader name or title', function () {
    $user = User::factory()->create(['name' => 'alice']);
    listDeck($user, 'mazzo-luke', 'Luke Skywalker', 'Faithful Friend');
    listDeck($user, 'mazzo-sabine', 'Sabine Wren', 'Galvanized Revolutionary');

    $byName = $this->get(route('decks.index', ['leader' => 'Sabine']))->viewData('decks')->pluck('name')->all();
    $byTitle = $this->get(route('decks.index', ['leader' => 'Faithful']))->viewData('decks')->pluck('name')->all();

    expect($byName)->toBe(['mazzo-sabine'])
        ->and($byTitle)->toBe(['mazzo-luke']);
});

test('the list filters by format and rejects an unknown format', function () {
    $user = User::factory()->create(['name' => 'alice']);
    listDeck($user, 'mazzo-premier', attributes: ['format' => 'premier']);
    listDeck($user, 'mazzo-eternal', attributes: ['format' => 'eternal']);

    $names = $this->get(route('decks.index', ['formato' => 'eternal']))->assertOk()->viewData('decks')->pluck('name')->all();

    expect($names)->toBe(['mazzo-eternal']);
    $this->get(route('decks.index', ['formato' => 'inventato']))->assertSessionHasErrors('formato');
});

test('"miei" keeps only the decks of the logged user and is ignored for guests', function () {
    $alice = User::factory()->create(['name' => 'alice']);
    $bob = User::factory()->create(['name' => 'bob']);
    listDeck($alice, 'di-alice');
    listDeck($bob, 'di-bob');

    $guest = $this->get(route('decks.index', ['miei' => 1]))->viewData('decks')->pluck('name')->all();
    $mine = $this->actingAs($alice)->get(route('decks.index', ['miei' => 1]))->viewData('decks')->pluck('name')->all();

    expect($mine)->toBe(['di-alice'])
        ->and($guest)->toHaveCount(2);
});

test('private decks of other users never appear, not even searching for their name', function () {
    $alice = User::factory()->create(['name' => 'alice']);
    $bob = User::factory()->create(['name' => 'bob']);
    listDeck($alice, 'segreto-di-alice', attributes: ['is_public' => false]);

    $asBob = $this->actingAs($bob)->get(route('decks.index', ['cerca' => 'segreto']))->assertOk()->viewData('decks');
    $asAlice = $this->actingAs($alice)->get(route('decks.index', ['cerca' => 'segreto']))->viewData('decks');

    expect($asBob->total())->toBe(0)
        ->and($asAlice->total())->toBe(1);
});

test('only the latest version of a deck is found', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $v1 = listDeck($user, 'evoluto');
    makeDeck($user, [], ['name' => 'evoluto', 'version' => 2, 'previous_version_id' => $v1->id]);

    $decks = $this->get(route('decks.index', ['cerca' => 'evoluto']))->viewData('decks');

    expect($decks->total())->toBe(1)
        ->and($decks->first()->version)->toBe(2);
});

test('an empty result with filters says that no deck matches', function () {
    $this->get(route('decks.index', ['cerca' => 'non-esiste']))
        ->assertOk()
        ->assertSee('Nessun mazzo corrisponde ai filtri');
    $this->get(route('decks.index'))->assertOk()->assertSee('Nessun mazzo.');
});
