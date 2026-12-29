<?php

use App\Models\Aspect;
use App\Models\User;
use App\Services\DeckComparer;
use App\Services\DeckExporter;

/**
 * Three units whose default order (aspects, then cost) is the opposite of the old "cost, then name" one
 * Tre unità in cui l'ordine di default (aspetti, poi costo) è l'opposto del vecchio "costo, poi nome"
 */
function orderedDeck(User $user): array
{
    $first = Aspect::create(['name' => 'Vigilanza', 'slug' => 'vigilance', 'order' => 1, 'color' => '#4073d4']);
    $second = Aspect::create(['name' => 'Comando', 'slug' => 'command', 'order' => 2, 'color' => '#3f9d4a']);

    $neutral = makeCard(['name' => 'Alfa neutra', 'cost' => 1]);
    $green = makeCard(['name' => 'Beta verde', 'cost' => 2]);
    $blue = makeCard(['name' => 'Gamma blu', 'cost' => 5]);
    $green->aspects()->attach($second->id, ['position' => 1]);
    $blue->aspects()->attach($first->id, ['position' => 1]);

    // inserite al contrario, per non dipendere dall'ordine di inserimento
    $deck = makeDeck($user, [[$neutral, 1], [$green, 1], [$blue, 1]]);
    $deck->sideboard()->attach([$neutral->id => ['quantity' => 1], $green->id => ['quantity' => 1], $blue->id => ['quantity' => 1]]);

    return [$deck->fresh(), ['Gamma blu', 'Beta verde', 'Alfa neutra']];
}

test('deck relations return cards in the default card order', function () {
    [$deck, $names] = orderedDeck(User::factory()->create());

    expect($deck->cards->pluck('name')->all())->toBe($names)
        ->and($deck->sideboard->pluck('name')->all())->toBe($names)
        ->and($deck->cards()->count())->toBe(3);
});

test('deck page, draws, export, compare and API list cards in the default card order', function () {
    $user = User::factory()->create();
    [$deck, $names] = orderedDeck($user);
    $this->actingAs($user);

    $this->get(route('decks.show', [$user->name, $deck->name]))->assertOk()->assertSeeInOrder([...$names, ...$names]);
    $this->get(route('decks.draws', [$user->name, $deck->name]))->assertOk()->assertSeeInOrder($names);

    $text = (new DeckExporter)->toText($deck);
    expect($text)->toBe("Deck\n1 | Gamma blu\n1 | Beta verde\n1 | Alfa neutra\n\nSideboard\n1 | Gamma blu\n1 | Beta verde\n1 | Alfa neutra\n");

    $comparison = (new DeckComparer)->compare($deck, $deck->fresh());
    expect(array_map(fn ($row) => $row['card']->name, $comparison['sideboard']))->toBe($names)
        ->and(array_map(fn ($row) => $row['card']->name, $comparison['common']))->toBe($names);

    $this->getJson("/api/decks/{$user->name}/{$deck->name}")->assertOk()
        ->assertJsonPath('data.cards.0.name', $names[0])
        ->assertJsonPath('data.sideboard.2.name', $names[2]);
});
