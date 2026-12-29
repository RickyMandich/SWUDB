<?php

use App\Models\Expansion;
use App\Models\User;

/**
 * Two sets where rotation order and expansion (release) order disagree with the card codes
 * Due set in cui ordine per rotazione e per espansione (uscita) sono diversi
 */
function twoRotations(): array
{
    Expansion::create(['expansion' => 'OLD', 'legal_date' => '2024-01-01', 'rotation' => '1']);
    Expansion::create(['expansion' => 'MID', 'legal_date' => '2024-06-01', 'rotation' => '1']);
    Expansion::create(['expansion' => 'NEW', 'legal_date' => '2025-01-01', 'rotation' => '2']);

    return [
        makeCard(['expansion' => 'NEW', 'name' => 'Alfa', 'cost' => 1]),
        makeCard(['expansion' => 'MID', 'name' => 'Beta', 'cost' => 1]),
        makeCard(['expansion' => 'OLD', 'name' => 'Gamma', 'cost' => 3]),
    ];
}

// rotazione: la 1 con i set mescolati (Beta costa meno di Gamma), poi la 2; espansione: OLD, MID, NEW
$byRotation = ['Beta', 'Gamma', 'Alfa'];
$byExpansion = ['Gamma', 'Beta', 'Alfa'];

test('deck, missing cards, export and API follow rotation by default and expansion on request', function () use ($byRotation, $byExpansion) {
    $user = User::factory()->create();
    $deck = makeDeck($user, array_map(fn ($card) => [$card, 1], twoRotations()));
    $this->actingAs($user);
    $show = route('decks.show', [$user->name, $deck->name]);
    $gap = route('decks.gap', [$user->name, $deck->name, 1]);
    $export = route('decks.export', [$user->name, $deck->name, 'txt']);
    $names = fn () => array_column($this->get($gap)->assertOk()->viewData('exportRows'), 'name');

    $this->get($show)->assertOk()->assertSeeInOrder($byRotation);
    expect($names())->toBe($byRotation);
    expect($this->get($export)->getContent())->toBe("Deck\n1 | Beta\n1 | Gamma\n1 | Alfa\n");

    // la scelta si ricorda nelle pagine successive
    $this->get($show.'?ordine=espansione')->assertOk()->assertSeeInOrder($byExpansion);
    expect($names())->toBe($byExpansion);
    expect($this->get($export)->getContent())->toBe("Deck\n1 | Gamma\n1 | Beta\n1 | Alfa\n");

    $this->getJson("/api/decks/{$user->name}/{$deck->name}?ordine=espansione")->assertJsonPath('data.cards.0.name', 'Gamma');
});

test('wishlist page and lines to copy follow the chosen order', function () use ($byRotation, $byExpansion) {
    $user = User::factory()->create();
    foreach (twoRotations() as $card) {
        $user->wishlistCards()->create(['card_id' => $card->id, 'quantity' => 1]);
    }
    $this->actingAs($user);

    foreach (['rotazione' => $byRotation, 'espansione' => $byExpansion] as $order => $expected) {
        $response = $this->get(route('wishlist.index', ['ordine' => $order]))->assertOk();
        expect($response->viewData('cards')->pluck('name')->all())->toBe($expected)
            ->and(array_column($response->viewData('exportRows'), 'name'))->toBe($expected);
    }
});
