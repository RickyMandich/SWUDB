<?php

use App\Jobs\UpdateCardPricesJob;
use App\Models\CardPrice;
use App\Models\CollectionCard;
use App\Models\SystemError;
use App\Models\User;
use App\Services\Cardmarket\CardmarketMatcher;
use App\Services\Cardmarket\CardmarketPriceUpdater;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/** Finge i file Cardmarket e l'API in inglese. $guides: idProduct => [avg7, avg7 foil] */
function fakeCardmarket(array $products, array $guides, array $names): void
{
    $entry = fn (int $id, array $values) => ['idProduct' => $id, 'avg7' => $values[0], 'avg' => $values[0], 'avg7-foil' => $values[1] ?? null, 'avg-foil' => $values[1] ?? null, 'low' => 0.02, 'low-foil' => 0.02];

    // una nuova chiamata deve sostituire la finta precedente, non aggiungersi
    Http::swap(new Factory);
    Http::fake([
        '*products_singles*' => Http::response(['products' => array_map(fn (array $p) => ['idProduct' => $p[0], 'name' => $p[1], 'idExpansion' => $p[2] ?? 5618], $products)]),
        '*price_guide*' => Http::response(['createdAt' => '2026-12-29T02:45:00+0100', 'priceGuides' => array_map($entry, array_keys($guides), $guides)]),
        '*card-database*' => Http::response(['other' => [
            'totalPages' => 1,
            'docs' => array_map(fn (string $swuId, array $name) => ['id' => $swuId, 'card' => ['title' => $name[0], 'subtitle' => $name[1] ?? null]], array_keys($names), $names),
        ]]),
    ]);
}

function priceOf(string $cardId): ?CardPrice
{
    return CardPrice::where('card_id', $cardId)->first();
}

function setPrice(string $cardId, ?float $avg7, array $attributes = []): CardPrice
{
    return CardPrice::create($attributes + [
        'card_id' => $cardId, 'source' => CardPrice::SOURCE, 'product_id' => 1, 'finish' => 'normal',
        'match_status' => 'auto', 'avg7' => $avg7, 'priced_at' => now(),
    ]);
}

test('matching names ignore punctuation, accents, tokens and the second face', function () {
    expect(CardmarketMatcher::nameKey('Han Solo, Audacious Smuggler'))->toBe('han solo audacious smuggler')
        ->and(CardmarketMatcher::nameKey('Battle Droid Token'))->toBe('battle droid')
        ->and(CardmarketMatcher::nameKey('Chancellor Palpatine // Darth Sidious, Playing Both Sides'))->toBe('chancellor palpatine playing both sides')
        ->and(CardmarketMatcher::finishes(['avg7' => 1.5, 'low-foil' => 3]))->toBe(['normal'])
        ->and(CardmarketMatcher::finishes(['low-foil' => 3]))->toBe(['foil']);
});

test('the command pairs cards with products and saves the 7 day price without touching the cards', function () {
    $card = makeCard(['swu_id' => 'a1', 'variant_code' => 'standard']);
    $foil = makeCard(['swu_id' => 'a2', 'variant_code' => 'standard-foil', 'original_card_id' => $card->id]);
    $unknown = makeCard(['swu_id' => 'zz']);
    $before = $card->fresh()->getAttributes();
    fakeCardmarket([[10, 'Luke, Jedi']], [10 => [1.25, 4.5]], ['a1' => ['Luke', 'Jedi'], 'a2' => ['Luke', 'Jedi']]);

    $this->artisan('cards:prices')->assertSuccessful();

    expect(priceOf($card->id))->avg7->toBe(1.25)->product_id->toBe(10)->finish->toBe('normal')->match_status->toBe('auto')
        ->and(priceOf($foil->id))->avg7->toBe(4.5)->finish->toBe('foil')
        ->and(priceOf($unknown->id))->avg7->toBeNull()->match_status->toBe('unmatched')
        ->and($card->fresh()->getAttributes())->toBe($before);
});

test('a missing value keeps the last valid price', function () {
    $card = makeCard(['swu_id' => 'a1']);
    fakeCardmarket([[10, 'Luke']], [10 => [2.0]], ['a1' => ['Luke']]);
    $this->artisan('cards:prices')->assertSuccessful();

    fakeCardmarket([[10, 'Luke']], [10 => [0]], ['a1' => ['Luke']]);
    $this->artisan('cards:prices')->assertSuccessful();

    expect(priceOf($card->id))->avg7->toBe(2.0)->product_id->toBe(10);
});

test('a broken download changes nothing and is reported', function () {
    $card = makeCard();
    setPrice($card->id, 3.0);
    Http::fake(['*' => Http::response('', 500)]);

    $this->artisan('cards:prices')->assertFailed();

    expect(priceOf($card->id)->avg7)->toBe(3.0)->and(SystemError::count())->toBe(1);
});

test('a pairing chosen by hand survives a rematch', function () {
    $card = makeCard(['swu_id' => 'a1']);
    fakeCardmarket([[10, 'Luke'], [11, 'Leia']], [10 => [2.0], 11 => [7.0]], ['a1' => ['Luke']]);
    $this->artisan('cards:prices')->assertSuccessful();

    $this->seed(PermissionSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    $this->actingAs($admin)->put(route('admin.prices.update', priceOf($card->id)), ['choice' => '11:normal', 'finish' => 'normal'])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->artisan('cards:prices', ['--rematch' => true])->assertSuccessful();

    expect(priceOf($card->id))->match_status->toBe('manual')->product_id->toBe(11)->avg7->toBe(7.0);

    $this->actingAs($admin)->put(route('admin.prices.update', priceOf($card->id)), ['choice' => 'none', 'finish' => 'normal']);
    expect(priceOf($card->id))->product_id->toBeNull()->avg7->toBeNull()->match_status->toBe('manual');
});

test('the price admin pages need the cards permission', function () {
    $this->seed(PermissionSeeder::class);
    Queue::fake();
    $this->actingAs(User::factory()->create())->get(route('admin.prices.index'))->assertForbidden();

    $admin = User::factory()->create()->assignRole('admin');
    $card = makeCard(['name' => 'Luke']);
    setPrice($card->id, 1.0, ['match_status' => 'guess', 'name_en' => 'Luke']);

    $this->actingAs($admin)->get(route('admin.prices.index'))->assertOk()->assertSee('Luke')->assertSee('Conferma');
    $this->actingAs($admin)->put(route('admin.prices.expansion', 5618), ['set_codes' => ' sor, gg '])->assertRedirect();
    $this->actingAs($admin)->post(route('admin.prices.refresh'), ['rematch' => 1])->assertRedirect();

    $this->assertDatabaseHas('cardmarket_expansions', ['id' => 5618, 'set_codes' => 'SOR,GG']);
    Queue::assertPushed(UpdateCardPricesJob::class, fn ($job) => $job->rematch);
});

test('the deck pages show the cheapest version and what the missing cards cost', function () {
    $user = User::factory()->create();
    $card = makeCard(['name' => 'Luke']);
    $variant = makeCard(['name' => 'Luke', 'original_card_id' => $card->id, 'variant_type' => 'Hyperspace']);
    setPrice($card->id, 5.0);
    setPrice($variant->id, 2.0);
    $deck = makeDeck($user, [[$card, 3]]);

    $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]))->assertOk()
        ->assertSee('Costo delle mancanti')->assertSee('€ 6,00')->assertSee('Hyperspace');
    $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name, 'prezzo' => 1]))->assertOk();
    $this->actingAs($user)->get(route('decks.show', [$user->name, $deck->name]))->assertOk()->assertSee('€ 6,00');
});

test('the collection value counts every copy at the price of its own printing', function () {
    $user = User::factory()->create();
    $card = makeCard(['name' => 'Luke']);
    $variant = makeCard(['name' => 'Luke', 'original_card_id' => $card->id, 'variant_type' => 'Showcase']);
    $unpriced = makeCard();
    setPrice($card->id, 1.5);
    setPrice($variant->id, 20.0);
    foreach ([[$card, 2], [$variant, 1], [$unpriced, 4]] as [$owned, $quantity]) {
        CollectionCard::create(['user_id' => $user->id, 'card_id' => $owned->id, 'quantity' => $quantity]);
    }

    $this->actingAs($user)->get(route('collection.value'))->assertOk()
        ->assertSee('€ 23,00')->assertSee('3 di 7')->assertSee('Showcase');
});

test('card pages and catalogue show the price', function () {
    $card = makeCard(['name' => 'Luke']);
    setPrice($card->id, 12.34);

    $this->get(route('cards.show', [$card->expansion, $card->number]))->assertOk()->assertSee('€ 12,34')->assertSee('Cardmarket');
    $this->get(route('cards.index'))->assertOk()->assertSee('€ 12,34');
});

test('the english names are read page by page and a run out of time resumes', function () {
    $first = makeCard(['swu_id' => 'a1']);
    $second = makeCard(['swu_id' => 'a2']);
    fakeCardmarket([[10, 'Luke'], [11, 'Leia']], [10 => [2.0], 11 => [7.0]], []);
    $page = fn (string $id, string $title) => ['other' => ['totalPages' => 2, 'docs' => [['id' => $id, 'card' => ['title' => $title]]]]];
    Http::swap(new Factory);
    Http::fake([
        '*products_singles*' => Http::response(['products' => [['idProduct' => 10, 'name' => 'Luke', 'idExpansion' => 5618], ['idProduct' => 11, 'name' => 'Leia', 'idExpansion' => 5618]]]),
        '*price_guide*' => Http::response(['priceGuides' => [['idProduct' => 10, 'avg7' => 2.0], ['idProduct' => 11, 'avg7' => 7.0]]]),
        '*page=1&*' => Http::response($page('a1', 'Luke')),
        '*page=2&*' => Http::response($page('a2', 'Leia')),
    ]);
    $updater = app(CardmarketPriceUpdater::class);

    // tempo zero: solo la prima pagina, e nessun abbinamento finché i nomi sono a metà
    expect($updater->update(false, 0)['pending'])->toBeTrue()
        ->and(priceOf($first->id)->name_en)->toBe('Luke')
        ->and(priceOf($first->id)->product_id)->toBeNull()
        ->and(priceOf($second->id))->toBeNull();

    expect($updater->update(false, 0)['pending'])->toBeFalse()
        ->and(priceOf($first->id)->avg7)->toBe(2.0)
        ->and(priceOf($second->id)->avg7)->toBe(7.0);
});

test('the button job queues itself again while the names are incomplete', function () {
    Queue::fake();
    $updater = Mockery::mock(CardmarketPriceUpdater::class);
    $updater->shouldReceive('update')->once()->andReturn(['pending' => true]);

    (new UpdateCardPricesJob(true))->handle($updater);

    Queue::assertPushed(UpdateCardPricesJob::class, fn ($job) => $job->rematch);
});
