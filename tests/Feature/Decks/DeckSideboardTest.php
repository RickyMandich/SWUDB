<?php

use App\Enums\DeckFormat;
use App\Models\Deck;
use App\Models\User;
use App\Services\DeckComparer;
use App\Services\DeckExporter;
use App\Services\DeckGapCalculator;
use App\Services\DeckImporter;
use App\Services\DeckValidation\DeckFormatValidatorFactory;

function sideDeck(User $user, array $main = [], array $side = [], array $attributes = []): Deck
{
    $deck = Deck::create($attributes + ['user_id' => $user->id, 'name' => 'Side', 'format' => DeckFormat::Eternal, 'version' => 1]);
    $deck->cards()->attach(array_map(fn (int $q) => ['quantity' => $q], $main));
    $deck->sideboard()->attach(array_map(fn (int $q) => ['quantity' => $q], $side));

    return $deck;
}

function sideErrors(Deck $deck): string
{
    return implode(' ', DeckFormatValidatorFactory::make($deck->format)->validate($deck->fresh()));
}

test('the editor saves main deck and sideboard, also for a card that is only in the sideboard', function () {
    $user = User::factory()->create();
    [$both, $only] = [makeCard(), makeCard()];
    $deck = sideDeck($user);

    $this->actingAs($user)->put(route('decks.sync-cards', [$user->name, $deck->name]), ['cards' => [
        ['card_id' => $both->id, 'quantity' => 2, 'sideboard' => 1],
        ['card_id' => $only->id, 'quantity' => 0, 'sideboard' => 3],
    ]])->assertRedirect();

    expect($deck->cards()->pluck('cards.id')->all())->toBe([$both->id])
        ->and($deck->sideboardQuantities())->toEqual([$both->id => ['quantity' => 1], $only->id => ['quantity' => 3]]);

    $this->get(route('decks.edit', [$user->name, $deck->name]))->assertOk()->assertSee('Sideboard');
    $this->get(route('decks.show', [$user->name, $deck->name]))->assertOk()->assertSee('sideboard 4');
    $this->get(route('cards.show', [$only->expansion, $only->number]))->assertOk()->assertSee($deck->name);
});

test('sideboard rules: size, leaders, copies across deck and sideboard, Twin Suns', function () {
    $user = User::factory()->create();
    $unit = makeCard();
    $leader = makeCard(['type' => 'Leader']);
    $filler = collect(range(1, 3))->map(fn () => makeCard());

    $deck = sideDeck($user, [$unit->id => 2], [$unit->id => 2, $leader->id => 1] + $filler->mapWithKeys(fn ($c) => [$c->id => 3])->all());

    expect(sideErrors($deck))->toContain('al massimo 10 carte (ora 12)')
        ->toContain('leader e basi non possono stare nella sideboard')
        ->toContain('tra mazzo e sideboard (4/3)');

    $deck->update(['format' => DeckFormat::TwinSuns]);

    expect(sideErrors($deck))->toContain('Twin Suns non ammette la sideboard');
});

test('sideboard cards are needed like the others', function () {
    $user = User::factory()->create();
    [$main, $side] = [makeCard(), makeCard()];
    $deck = sideDeck($user, [$main->id => 1], [$main->id => 1, $side->id => 2]);

    $gap = (new DeckGapCalculator)->forDeck($deck->fresh(), $user);

    expect($gap['needed'])->toEqual([$main->id => 2, $side->id => 2])
        ->and($gap['missing'])->toEqual([$main->id => 2, $side->id => 2]);

    $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]))->assertOk()->assertSee($side->name);
});

test('new versions, copies, export, import of a deck of this site and compare keep the sideboard', function () {
    $user = User::factory()->create();
    [$main, $side] = [makeCard(), makeCard()];
    $deck = sideDeck($user, [$main->id => 3], [$side->id => 2], ['is_public' => true]);
    $expected = [$side->id => ['quantity' => 2]];

    expect($deck->createNextVersion()->sideboardQuantities())->toEqual($expected);

    $this->actingAs($user)->post(route('decks.copy', [$user->name, $deck->name, 1]))->assertRedirect();
    expect(Deck::where('name', 'copia di Side')->sole()->sideboardQuantities())->toEqual($expected);

    $exporter = new DeckExporter;
    foreach (['txt' => $exporter->toText($deck), 'json' => $exporter->toJson($deck)] as $format => $content) {
        $result = (new DeckImporter)->fromContent($content, $user, "da {$format}", DeckFormat::Eternal);
        expect($result['deck']->sideboardQuantities())->toEqual($expected);
    }

    $linked = (new DeckImporter)->fromUrl(config('app.url')."/mazzo/{$user->name}/Side/1", $user, 'collegato', DeckFormat::Eternal);
    expect($linked['deck']->sideboardQuantities())->toEqual($expected);

    $other = sideDeck($user, [$main->id => 3], [], ['name' => 'Senza']);
    $comparison = (new DeckComparer)->compare($deck->fresh(), $other);
    expect($comparison['sideboard'][0])->toMatchArray(['a' => 2, 'b' => 0])
        ->and($comparison['similarity'])->toBe(100.0);

    $this->getJson("/api/decks/{$user->name}/Side")->assertOk()->assertJsonCount(1, 'data.sideboard');
});

test('refreshing a linked deck creates a version when only the sideboard changes', function () {
    $user = User::factory()->create();
    [$main, $side] = [makeCard(), makeCard()];
    $origin = sideDeck($user, [$main->id => 3]);
    $importer = new DeckImporter;
    $linked = $importer->fromUrl(config('app.url')."/mazzo/{$user->name}/Side", $user, 'collegato', DeckFormat::Eternal)['deck'];

    $origin->sideboard()->attach($side->id, ['quantity' => 1]);
    $result = $importer->refresh($linked->fresh(), $user);

    expect($result['changed'])->toBeTrue()
        ->and($result['deck']->version)->toBe(2)
        ->and($result['deck']->sideboardQuantities())->toEqual([$side->id => ['quantity' => 1]]);
});
