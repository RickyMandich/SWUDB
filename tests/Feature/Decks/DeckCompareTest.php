<?php

use App\Models\User;

test('two public decks are compared', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $card = makeCard(['name' => 'Condivisa']);
    $a = makeDeck($user, [[$card, 2]], ['name' => 'mazzo-a']);
    $b = makeDeck($user, [[$card, 3]], ['name' => 'mazzo-b']);

    $response = $this->get(route('decks.compare', ['a' => $a->id, 'b' => $b->id]))->assertOk();

    expect($response->viewData('comparison'))->not->toBeNull()
        ->and($response->viewData('comparison')['sharedCopies'])->toBe(2);
    $response->assertSee('Somiglianza')->assertSee('Condivisa');
});

test('without both decks only the form is shown', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $a = makeDeck($user, [], ['name' => 'mazzo-a']);

    expect($this->get(route('decks.compare'))->assertOk()->viewData('comparison'))->toBeNull();
    expect($this->get(route('decks.compare', ['a' => $a->id]))->assertOk()->viewData('comparison'))->toBeNull();
});

test('a private deck of another user is forbidden, an unknown id is a 404', function () {
    $alice = User::factory()->create(['name' => 'alice']);
    $bob = User::factory()->create(['name' => 'bob']);
    $secret = makeDeck($alice, [], ['name' => 'segreto', 'is_public' => false]);
    $public = makeDeck($alice, [], ['name' => 'pubblico']);

    $this->get(route('decks.compare', ['a' => $secret->id, 'b' => $public->id]))->assertForbidden();
    $this->actingAs($bob)->get(route('decks.compare', ['a' => $public->id, 'b' => $secret->id]))->assertForbidden();
    $this->get(route('decks.compare', ['a' => $public->id, 'b' => 999999]))->assertNotFound();
});

test('the owner can compare their own private decks', function () {
    $alice = User::factory()->create(['name' => 'alice']);
    $secret = makeDeck($alice, [], ['name' => 'segreto', 'is_public' => false]);
    $public = makeDeck($alice, [], ['name' => 'pubblico']);

    $this->actingAs($alice)->get(route('decks.compare', ['a' => $secret->id, 'b' => $public->id]))->assertOk();
});

test('two versions of the same deck can be compared', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $card = makeCard();
    $v1 = makeDeck($user, [[$card, 1]], ['name' => 'evoluto']);
    $v2 = makeDeck($user, [[$card, 3]], ['name' => 'evoluto', 'version' => 2, 'previous_version_id' => $v1->id]);

    $comparison = $this->get(route('decks.compare', ['a' => $v1->id, 'b' => $v2->id]))->assertOk()->viewData('comparison');

    expect($comparison['changed'])->toHaveCount(1)
        ->and([$comparison['changed'][0]['a'], $comparison['changed'][0]['b']])->toBe([1, 3]);
});

test('the dropdowns never list the private decks of other users', function () {
    $alice = User::factory()->create(['name' => 'alice']);
    $bob = User::factory()->create(['name' => 'bob']);
    makeDeck($alice, [], ['name' => 'segreto-di-alice', 'is_public' => false]);
    makeDeck($bob, [], ['name' => 'pubblico-di-bob']);
    makeDeck($bob, [], ['name' => 'segreto-di-bob', 'is_public' => false]);

    $asGuest = $this->get(route('decks.compare'))->viewData('options')->pluck('name')->all();
    $asBob = $this->actingAs($bob)->get(route('decks.compare'))->viewData('options')->pluck('name')->all();

    expect($asGuest)->toBe(['pubblico-di-bob'])
        ->and($asBob)->toBe(['pubblico-di-bob', 'segreto-di-bob']);
});

test('the dropdowns list every version, sorted by owner, name and version', function () {
    $bob = User::factory()->create(['name' => 'bob']);
    $alice = User::factory()->create(['name' => 'alice']);
    $v1 = makeDeck($bob, [], ['name' => 'zeta']);
    makeDeck($bob, [], ['name' => 'zeta', 'version' => 2, 'previous_version_id' => $v1->id]);
    makeDeck($alice, [], ['name' => 'beta']);

    $options = $this->get(route('decks.compare'))->viewData('options');

    expect($options->map(fn ($d) => $d->user->name.'/'.$d->name.'/'.$d->version)->all())
        ->toBe(['alice/beta/1', 'bob/zeta/1', 'bob/zeta/2']);
});

test('the entry points link to the comparison', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $v1 = makeDeck($user, [], ['name' => 'evoluto']);
    $v2 = makeDeck($user, [], ['name' => 'evoluto', 'version' => 2, 'previous_version_id' => $v1->id]);

    $this->get(route('decks.versions', [$user->name, 'evoluto']))
        ->assertOk()
        ->assertSee('Confronta con la precedente')
        ->assertSee(route('decks.compare', ['a' => $v1->id, 'b' => $v2->id]));
    $this->get(route('decks.show', [$user->name, 'evoluto']))->assertOk()->assertSee(route('decks.compare', ['a' => $v2->id]));
    $this->get(route('decks.index'))->assertOk()->assertSee('Confronta mazzi');
});

test('the bad ids of the query string are refused', function () {
    $this->get(route('decks.compare', ['a' => 'abc']))->assertSessionHasErrors('a');
});
