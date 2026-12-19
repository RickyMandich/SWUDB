<?php

use App\Models\User;

// Piano 43: aprendo l'indirizzo di una variante si vede la variante; la carta base è tra le altre versioni.

it('mostra la variante in primo piano senza rimandare alla base', function () {
    $base = makeCard(['expansion' => 'SOR', 'number' => 5, 'name' => 'Carta Base']);
    makeCard(['expansion' => 'SOROP', 'number' => 305, 'name' => 'Carta Base', 'original_card_id' => $base->id,
        'variant_type' => 'Hyperspace', 'front_art_path' => 'cards/SOROP/305-front.webp']);

    $this->get(route('cards.show', ['SOROP', 305]))
        ->assertOk()
        ->assertSee('SOROP-305 - Carta Base', false)
        ->assertSee('cards/SOROP/305-front.webp');
});

it('elenca la base e le altre varianti come link, non la pagina che si sta guardando', function () {
    $base = makeCard(['expansion' => 'SOR', 'number' => 5]);
    makeCard(['expansion' => 'SOROP', 'number' => 305, 'original_card_id' => $base->id, 'variant_type' => 'Hyperspace']);
    makeCard(['expansion' => 'SORPR', 'number' => 7, 'original_card_id' => $base->id, 'variant_type' => 'Showcase']);

    $html = $this->get(route('cards.show', ['SOROP', 305]))->assertOk()->assertSee('Altre versioni')->assertSee('Versione base')->getContent();

    expect($html)->toContain('href="'.route('cards.show', ['SOR', 5]).'"')
        ->toContain('href="'.route('cards.show', ['SORPR', 7]).'"')
        ->not->toContain('href="'.route('cards.show', ['SOROP', 305]).'"');
});

it('la pagina della base elenca le varianti come link', function () {
    $base = makeCard(['expansion' => 'SOR', 'number' => 5]);
    makeCard(['expansion' => 'SOROP', 'number' => 305, 'original_card_id' => $base->id, 'variant_type' => 'Hyperspace']);

    $html = $this->get(route('cards.show', ['SOR', 5]))->assertOk()->assertDontSee('Versione base')->getContent();

    expect($html)->toContain('href="'.route('cards.show', ['SOROP', 305]).'"');
});

it('i desideri di una variante sono sulla carta base', function () {
    $base = makeCard(['expansion' => 'SOR', 'number' => 5]);
    makeCard(['expansion' => 'SOROP', 'number' => 305, 'original_card_id' => $base->id, 'variant_type' => 'Hyperspace']);
    $user = User::factory()->create();
    $user->wishlistCards()->create(['card_id' => $base->id, 'quantity' => 2]);

    $this->actingAs($user)->get(route('cards.show', ['SOROP', 305]))
        ->assertOk()
        ->assertSee('data-card="'.$base->id.'"', false);
});

it('una carta senza varianti non ha il blocco altre versioni', function () {
    makeCard(['expansion' => 'SOR', 'number' => 5]);

    $this->get(route('cards.show', ['SOR', 5]))->assertOk()->assertDontSee('Altre versioni');
});
