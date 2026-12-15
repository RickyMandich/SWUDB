<?php

use App\Models\User;

/**
 * Deck of the given user with a leader, a base and the given cards as [card, copies]
 * Mazzo dell'utente con un leader, una base e le carte indicate come [carta, copie]
 */
function drawsDeck(User $user, array $cards = [], array $attributes = [])
{
    $leader = makeCard(['type' => 'Leader', 'name' => 'Leader di prova', 'unique_card' => true]);
    $base = makeCard(['type' => 'Base', 'name' => 'Base di prova']);

    return makeDeck($user, array_merge([[$leader, 1], [$base, 1]], $cards), $attributes + ['name' => 'pescate']);
}

test('the page works for a public deck, guests included', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = drawsDeck($user, [[makeCard(['name' => 'Soldato']), 3]]);

    $this->get(route('decks.draws', [$user->name, $deck->name]))
        ->assertOk()
        ->assertSee('Ipotesi')
        ->assertSee('Soldato')
        ->assertSee('Il mulligan non è calcolato');
});

test('a private deck is forbidden to other users and guests but not to the owner', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = drawsDeck($user, [[makeCard(), 3]], ['is_public' => false]);
    $url = route('decks.draws', [$user->name, $deck->name]);

    $this->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs($user)->get($url)->assertOk();
});

test('leader and base are left out of the deck size and of the table', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = drawsDeck($user, [[makeCard(['name' => 'Soldato']), 3], [makeCard(['name' => 'Pilota']), 2]]);

    $response = $this->get(route('decks.draws', [$user->name, $deck->name]))->assertOk();

    expect($response->viewData('size'))->toBe(5)
        ->and($response->viewData('rows')->pluck('card.name')->all())->toEqualCanonicalizing(['Soldato', 'Pilota']);
    $response->assertDontSee('Leader di prova')->assertDontSee('Base di prova');
});

test('the chances in the table are the exact hypergeometric values', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $filler = makeCard(['name' => 'Riempitivo']);
    $target = makeCard(['name' => 'Bersaglio']);
    $deck = drawsDeck($user, [[$target, 1], [$filler, 49]]);

    $rows = $this->get(route('decks.draws', [$user->name, $deck->name]))->assertOk()->viewData('rows');
    $row = $rows->firstWhere('card.name', 'Bersaglio');

    expect($row['copies'])->toBe(1)
        ->and($row['chances'][1])->toEqualWithDelta(0.12, 1e-9)       // 6 carte
        ->and($row['chances'][2])->toEqualWithDelta(8 / 50, 1e-9)     // 8 carte
        ->and($row['chances'][6])->toEqualWithDelta(16 / 50, 1e-9);   // 16 carte
});

test('hand and draws per turn can be changed and bad values are refused', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = drawsDeck($user, [[makeCard(), 20]]);
    $url = route('decks.draws', [$user->name, $deck->name]);

    $response = $this->get($url.'?mano=7&pesca=1')->assertOk();
    expect($response->viewData('hand'))->toBe(7)
        ->and($response->viewData('perTurn'))->toBe(1);

    $this->get($url.'?mano=11')->assertSessionHasErrors('mano');
    $this->get($url.'?mano=0')->assertSessionHasErrors('mano');
    $this->get($url.'?pesca=6')->assertSessionHasErrors('pesca');
    $this->get($url.'?pesca=-1')->assertSessionHasErrors('pesca');
});

test('an empty deck does not break the page and warns that it is too small', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = drawsDeck($user);

    $this->get(route('decks.draws', [$user->name, $deck->name]))
        ->assertOk()
        ->assertSee('Mazzo troppo piccolo per un calcolo utile');
});

test('the summary uses the opening hand and the cost and type of the cards', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $cheapUnit = makeCard(['cost' => 1]);
    $deck = drawsDeck($user, [[$cheapUnit, 50]]);

    $summary = $this->get(route('decks.draws', [$user->name, $deck->name]))->viewData('summary');

    // il mazzo è fatto solo di unità economiche: in mano ci sono sempre
    expect($summary[0]['chance'])->toBe(1.0)
        ->and($summary[1]['chance'])->toBe(1.0)
        ->and($summary[2]['chance'])->toBe(1.0);
});

test('the deck page links to the draws page', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = drawsDeck($user, [[makeCard(), 3]]);

    $this->get(route('decks.show', [$user->name, $deck->name]))
        ->assertOk()
        ->assertSee(route('decks.draws', [$user->name, $deck->name, 1]));
});
