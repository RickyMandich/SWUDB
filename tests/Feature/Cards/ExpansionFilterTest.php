<?php

use App\Models\Card;
use App\Models\User;
use App\Services\CardSearch;

// Filtrando per un'espansione non devono sparire le carte che lì hanno solo una versione (promo), non la base.

function searchByExpansion(array $expansions, bool $includeVariants = false, bool $baseCards = false): array
{
    return app(CardSearch::class)
        ->apply(Card::query(), ['espansioni' => $expansions], $includeVariants, $baseCards)
        ->get()->pluck('id')->sort()->values()->all();
}

beforeEach(function () {
    $this->base = makeCard(['expansion' => 'SOR', 'number' => 5, 'name' => 'Con Promo']);
    $variant = ['expansion' => 'P25', 'name' => 'Con Promo', 'original_card_id' => $this->base->id];
    $this->promo = makeCard(['number' => 1] + $variant);
    $this->promoFoil = makeCard(['number' => 2] + $variant);
    $this->other = makeCard(['expansion' => 'SOR', 'number' => 6, 'name' => 'Senza Promo']);
});

it('in un set di sole promo mostra una promo per carta', function () {
    expect(searchByExpansion(['P25']))->toBe([$this->promo->id]);
});

it('mostra solo la base se anche il suo set è scelto', function () {
    expect(searchByExpansion(['SOR', 'P25']))->toBe(collect([$this->base->id, $this->other->id])->sort()->values()->all());
});

it('con baseCards restituisce la carta base anche se il set ha solo la promo', function () {
    expect(searchByExpansion(['P25'], baseCards: true))->toBe([$this->base->id]);
});

it('con le varianti elenca tutte le stampe del set', function () {
    expect(searchByExpansion(['P25'], includeVariants: true))
        ->toBe(collect([$this->promo->id, $this->promoFoil->id])->sort()->values()->all());
});

it('gli altri filtri restano applicati', function () {
    expect(app(CardSearch::class)->apply(Card::query(), ['espansioni' => ['P25'], 'nome' => 'Senza'])->count())->toBe(0);
});

it('il catalogo e l\'API mostrano la promo', function () {
    $this->get(route('cards.index', ['espansioni' => ['P25']]))
        ->assertOk()
        ->assertSee(route('cards.show', ['P25', 1]), false)
        ->assertDontSee(route('cards.show', ['SOR', 5]), false);

    $this->getJson('/api/cards/search?espansioni[]=P25')->assertOk()->assertJsonCount(1, 'data');
});

it('nella collezione "mancanti" mostra la base e la toglie se si possiede la promo', function () {
    $user = User::factory()->create();
    $url = route('collection.index', ['espansioni' => ['P25'], 'stato' => 'mancanti']);
    $ids = fn () => $this->actingAs($user)->get($url)->assertOk()->viewData('cards')->pluck('id')->all();

    expect($ids())->toBe([$this->base->id]);

    $user->collectionCards()->create(['card_id' => $this->promo->id, 'quantity' => 1]);

    expect($ids())->toBe([]);
});
