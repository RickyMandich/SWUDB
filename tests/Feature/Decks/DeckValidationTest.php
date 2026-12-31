<?php

use App\Models\Aspect;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Expansion;
use App\Models\User;
use App\Services\DeckValidation\DeckFormatValidatorFactory;

beforeEach(function () {
    Expansion::create(['expansion' => 'SOR', 'rotation' => '2', 'confirmed' => true,
        'legal_date' => '2024-03-08', 'group_main_expansion' => 'SOR']);
});

/**
 * Deck with the given leaders, base and enough 3-of cards to reach $size copies (1-of for Twin Suns)
 * Mazzo con i leader e la base indicati e tante carte quante servono per arrivare a $size copie
 */
function validationDeck(string $format, int $size, array $extra = [], ?int $leaders = null, ?Card $base = null, int $copies = 0): Deck
{
    $copies = $copies ?: ($format === 'twin_suns' ? 1 : 3);
    $leaders ??= $format === 'twin_suns' ? 2 : 1;

    $rows = [];
    for ($i = 0; $i < $leaders; $i++) {
        $rows[] = [makeCard(['type' => 'Leader']), 1];
    }
    $rows[] = [$base ?? makeCard(['type' => 'Base']), 1];

    for ($left = $size; $left > 0; $left -= $copies) {
        $rows[] = [makeCard(), min($copies, $left)];
    }

    return makeDeck(User::factory()->create(), array_merge($rows, $extra), ['format' => $format]);
}

function deckErrors(Deck $deck): array
{
    return DeckFormatValidatorFactory::make($deck->format)->validate($deck->fresh());
}

test('a complete deck is valid in every format', function (string $format, int $size) {
    expect(deckErrors(validationDeck($format, $size)))->toBe([]);
})->with([['premier', 50], ['eternal', 50], ['twin_suns', 80]]);

test('the minimum size counts the copies, without leaders and base', function (string $format, int $size) {
    $errors = deckErrors(validationDeck($format, $size - 1));

    expect($errors)->toHaveCount(1)
        ->and($errors[0])->toContain("almeno {$size} carte");
})->with([['premier', 50], ['eternal', 50], ['twin_suns', 80]]);

test('missing leader and base are both reported', function (string $format) {
    $user = User::factory()->create();
    $errors = implode(' ', deckErrors(makeDeck($user, [], ['format' => $format])));

    expect($errors)->toContain('leader')->toContain('1 base');
})->with(['premier', 'eternal', 'twin_suns']);

test('the standard copy limit is exceeded', function (string $format, int $size, int $copies, string $ratio) {
    $deck = validationDeck($format, $size, [[makeCard(['name' => 'Troppa']), $copies]]);
    $errors = deckErrors($deck);

    expect($errors)->toHaveCount(1)
        ->and($errors[0])->toContain('Troppe copie')->toContain('Troppa')->toContain($ratio);
})->with([['premier', 50, 4, '4/3'], ['eternal', 50, 4, '4/3'], ['twin_suns', 80, 2, '2/1']]);

test('max_copies overrides the standard limit', function () {
    $deck = validationDeck('premier', 50, [[makeCard(['max_copies' => 15]), 15]]);

    expect(deckErrors($deck))->toBe([]);
});

test('data vault as base asks for ten more cards', function (string $format, int $size) {
    $vault = fn () => Card::find('JTL24') ?? makeCard(['expansion' => 'JTL', 'number' => 24, 'type' => 'Base']);
    Expansion::updateOrCreate(['expansion' => 'JTL'], ['rotation' => '2', 'confirmed' => true]);

    $short = validationDeck($format, $size, base: $vault());
    expect(deckErrors($short))->toHaveCount(1);

    $short->cards()->attach(makeCards(10));
    expect(deckErrors($short))->toBe([]);
})->with([['premier', 50], ['eternal', 50], ['twin_suns', 80]]);

/** @return array<string, array{quantity: int}> */
function makeCards(int $count): array
{
    $rows = [];
    foreach (range(1, $count) as $i) {
        $rows[makeCard()->id] = ['quantity' => 1];
    }

    return $rows;
}

test('premier accepts only confirmed expansions of the last two rotations', function () {
    Expansion::create(['expansion' => 'SHD', 'rotation' => '1', 'confirmed' => true,
        'legal_date' => '2024-01-01', 'group_main_expansion' => 'SHD']);
    Expansion::create(['expansion' => 'OLD', 'rotation' => '0', 'confirmed' => true]);
    Expansion::create(['expansion' => 'NEW', 'rotation' => '2', 'confirmed' => false]);

    $ok = validationDeck('premier', 50, [[makeCard(['expansion' => 'SHD']), 1]]);
    expect(deckErrors($ok))->toBe([]);

    $ok->cards()->attach(makeCard(['expansion' => 'OLD', 'name' => 'Vecchia'])->id, ['quantity' => 1]);
    $ok->cards()->attach(makeCard(['expansion' => 'NEW', 'name' => 'Ignota'])->id, ['quantity' => 1]);
    $errors = implode(' ', deckErrors($ok));

    expect($errors)->toContain('Vecchia')->toContain('Ignota')->toContain('fuori rotazione');
});

test('a new rotation drops the oldest one only when its first main set is out', function () {
    $this->travelTo('2026-03-01');
    Expansion::create(['expansion' => 'SHD', 'rotation' => '1', 'confirmed' => true,
        'legal_date' => '2024-01-01', 'group_main_expansion' => 'SHD']);
    Expansion::create(['expansion' => 'NXT', 'rotation' => '3', 'confirmed' => true,
        'legal_date' => '2026-03-13', 'group_main_expansion' => 'NXT']);
    // a promo already out does not start the rotation
    // una promo già uscita non fa partire la rotazione
    Expansion::create(['expansion' => 'PRM', 'rotation' => '3', 'confirmed' => true, 'legal_date' => '2026-01-01']);

    expect(Expansion::validExpansions()->all())->toEqualCanonicalizing(['SOR', 'SHD', 'NXT', 'PRM']);

    $this->travelTo('2026-03-13');

    expect(Expansion::validExpansions()->all())->toEqualCanonicalizing(['SOR', 'NXT', 'PRM']);
});

test('eternal has no rotation', function () {
    Expansion::create(['expansion' => 'OLD', 'rotation' => '0', 'confirmed' => false]);

    expect(deckErrors(validationDeck('eternal', 50, [[makeCard(['expansion' => 'OLD']), 1]])))->toBe([]);
});

test('twin suns leaders cannot have different secondary aspects', function (?string $first, ?string $second, bool $valid) {
    $deck = validationDeck('twin_suns', 80, leaders: 0);

    foreach ([$first, $second] as $name) {
        $leader = makeCard(['type' => 'Leader']);
        if ($name) {
            $aspect = Aspect::firstOrCreate(['name' => $name], ['color' => '#000000', 'slug' => str($name)->slug(), 'order' => $name === 'Eroismo' ? 5 : 6]);
            $leader->aspects()->attach($aspect->id, ['position' => 1]);
        }
        $deck->cards()->attach($leader->id, ['quantity' => 1]);
    }

    expect(deckErrors($deck))->toBe($valid ? [] : ['I due leader hanno aspetti secondari diversi.']);
})->with([
    'stesso aspetto' => ['Eroismo', 'Eroismo', true],
    'uno solo' => ['Eroismo', null, true],
    'nessuno' => [null, null, true],
    'diversi' => ['Eroismo', 'Malvagità', false],
]);
