<?php

use App\Services\SwuCardMapper;

// I documenti sono stampe reali dell'API nuova (tests/Fixtures/swu-new-api.json):
// 0 leader SOR · 1 base IBH · 2 unità IC27 · 3 variante hyperspace (GG) · 4 variante weekly play (ASHWP) · 5 variante senza legacyUid (G26)
function swuFixtureDoc(int $index): array
{
    static $docs = null;
    $docs ??= json_decode(file_get_contents(base_path('tests/Fixtures/swu-new-api.json')), true);

    return $docs[$index];
}

it('porta gli UID a 10 cifre e scarta i valori vuoti', function () {
    expect(SwuCardMapper::uid('694894752'))->toBe('0694894752')
        ->and(SwuCardMapper::uid(694894752))->toBe('0694894752')
        ->and(SwuCardMapper::uid('8560666697'))->toBe('8560666697')
        ->and(SwuCardMapper::uid(null))->toBeNull()
        ->and(SwuCardMapper::uid(''))->toBeNull();
});

it('mappa un leader con i campi che il DB usa', function () {
    $data = (new SwuCardMapper)->map(swuFixtureDoc(0));

    expect($data)->toMatchArray([
        'swu_id' => '6abba27c5c798b153098e22e',
        'cid' => '8560666697',
        'number' => 1,
        'name' => 'Direttore Krennic',
        'title' => 'Ambizioni Di Potere',
        'type' => 'Leader',
        'rarity' => 'Comune',
        'arena' => 'Terrestre',
        'health' => 7,
        'power' => 2,
        'artist' => 'Ario Murti',
        'variant_code' => 'standard',
    ])
        ->and($data['set'])->toMatchArray(['code' => 'SOR', 'release_date' => '2024-03-01'])
        ->and(collect($data['aspects'])->pluck('slug')->all())->toBe(['vigilance', 'villainy'])
        ->and($data['traits'])->toBe(['Imperiale', 'Ufficiale'])
        ->and($data['text'])->not->toContain('payload-richtext')->toContain('Azione Epica')
        ->and($data['deploy_text'])->toContain('Recupero 2')
        ->and($data['front_url'])->toEndWith('.webp')->and($data['back_url'])->toEndWith('.webp');
});

it('lascia a null titolo, retro e testo di unità senza retro né sottotitolo', function () {
    $data = (new SwuCardMapper)->map(swuFixtureDoc(1));

    expect($data['title'])->toBeNull()->and($data['type'])->toBe('Base')->and($data['cost'])->toBe(0);
    expect((new SwuCardMapper)->map(swuFixtureDoc(2))['back_url'])->toBeNull();
});

it('lega una variante al suo originale con gli UID a 10 cifre', function () {
    $data = (new SwuCardMapper)->map(swuFixtureDoc(4));

    expect($data['cid'])->toBe('2851839336')
        ->and($data['original_uids'])->toBe(['0694894752'])
        ->and($data['variant_code'])->toBe('weekly-play')
        ->and($data['printing'])->toBe('variant')
        ->and($data['set']['code'])->toBe('ASHWP');
});

it('usa la coda dell\'id come cid quando manca legacyUid', function () {
    $data = (new SwuCardMapper)->map(swuFixtureDoc(5));

    expect($data['cid'])->toBe('7424508b2c')->and($data['swu_id'])->toBe('6b08308f6685a37424508b2c');
});

it('prende l\'artista dalla stampa predefinita quando manca sul documento', function () {
    $doc = swuFixtureDoc(0);
    $doc['artist'] = null;

    expect((new SwuCardMapper)->map($doc)['artist'])->toBe('Ario Murti');
});

it('ricostruisce il retro di un leader quando l\'API non lo collega', function () {
    $doc = swuFixtureDoc(0);
    $doc['reverse']['cardImage'] = null;
    $doc['cardImage'] = ['url' => 'https://cdn.svc.asmodee.net/production-payload-swu/card_medias/0018a_SWH06_RYXLX_DJ_IT.png'];

    expect((new SwuCardMapper)->map($doc)['back_url'])
        ->toBe('https://cdn.svc.asmodee.net/production-payload-swu/card_medias/0018b_SWH06_RYXNX_DJ_IT.png');
});

it('non inventa il retro di carte senza retro o con un nome file diverso', function () {
    expect((new SwuCardMapper)->map(swuFixtureDoc(2))['back_url'])->toBeNull();

    $doc = swuFixtureDoc(0);
    $doc['reverse']['cardImage'] = null;
    $doc['cardImage'] = ['url' => 'https://cdn.example.com/altro-nome.png'];

    expect((new SwuCardMapper)->map($doc)['back_url'])->toBeNull();
});
