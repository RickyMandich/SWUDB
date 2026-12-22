<?php

use App\Models\Expansion;
use App\Services\ReprintFinder;

beforeEach(function () {
    Expansion::create(['expansion' => 'SOR', 'legal_date' => '2024-03-08', 'rotation' => '1']);
    Expansion::create(['expansion' => 'TWI', 'legal_date' => '2024-11-08', 'rotation' => '1']);
    Expansion::create(['expansion' => 'P25', 'legal_date' => '2025-01-01', 'rotation' => '1']);

    $marine = ['name' => 'Marine', 'title' => null, 'cost' => 2, 'power' => 3, 'health' => 3];
    $this->first = makeCard(['expansion' => 'SOR', 'number' => 10] + $marine);
    $this->reprint = makeCard(['expansion' => 'TWI', 'number' => 20] + $marine);
    // stesso nome ma statistiche diverse: è un'altra carta
    makeCard(['expansion' => 'TWI', 'number' => 21, 'health' => 4] + $marine);
    // solo una promo in un altro set
    $this->withPromo = makeCard(['expansion' => 'SOR', 'number' => 11, 'name' => 'Solo Promo']);
    makeCard(['expansion' => 'P25', 'number' => 1, 'name' => 'Solo Promo', 'original_card_id' => $this->withPromo->id]);
    // variante nello stesso set: non è una ristampa
    $plain = makeCard(['expansion' => 'SOR', 'number' => 12, 'name' => 'Hyper']);
    makeCard(['expansion' => 'SOR', 'number' => 300, 'name' => 'Hyper', 'original_card_id' => $plain->id]);
});

$summary = fn (bool $baseOnly = false) => app(ReprintFinder::class)->bySet($baseOnly)
    ->map(fn ($entries) => $entries->mapWithKeys(fn ($e) => [$e['card']->id => array_keys($e['others'])])->all())
    ->all();

it('elenca per ogni set base le carte presenti anche altrove', function () use ($summary) {
    expect($summary())->toBe([
        'TWI' => [$this->reprint->id => ['SOR']],
        'SOR' => [$this->first->id => ['TWI'], $this->withPromo->id => ['P25']],
    ]);
});

it('con solo set base ignora le promo', function () use ($summary) {
    expect($summary(true))->toBe([
        'TWI' => [$this->reprint->id => ['SOR']],
        'SOR' => [$this->first->id => ['TWI']],
    ]);
});

it('conta un sottoinsieme come il suo set principale', function () use ($summary) {
    Expansion::where('expansion', 'P25')->update(['group_main_expansion' => 'SOR']);

    expect($summary()['SOR'])->toBe([$this->first->id => ['TWI']]);
});

it('la pagina è pubblica e filtra per set', function () {
    $this->get(route('reprints.index'))->assertOk()->assertSee('anche in');

    $this->get(route('reprints.index', ['set' => 'TWI', 'solo_base' => 1]))
        ->assertOk()
        ->assertViewHas('sections', fn ($sections) => $sections->keys()->all() === ['TWI']);
});
