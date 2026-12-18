<?php

use App\Models\User;

test('a public deck has the share buttons and a link preview with the leader art', function () {
    $owner = User::factory()->create(['name' => 'alice']);
    $leader = makeCard(['type' => 'Leader', 'name' => 'Ahsoka Tano', 'front_art_path' => 'cards/ahsoka.webp']);
    $base = makeCard(['type' => 'Base', 'name' => 'Capitale Imperiale']);
    makeDeck($owner, [[$leader, 1], [$base, 1]], ['name' => 'sabine']);

    $response = $this->get(route('decks.show', ['alice', 'sabine']))->assertOk();

    $response->assertSee('Copia link')
        ->assertSee('t.me/share/url', false)
        ->assertSee('wa.me/', false)
        ->assertSee('x.com/intent/post', false)
        ->assertSee('property="og:image" content="'.asset('storage/cards/ahsoka.webp').'"', false)
        ->assertSee('Ahsoka Tano · Capitale Imperiale');
});

test('the share link always points at the latest version', function () {
    $owner = User::factory()->create(['name' => 'alice']);
    $v1 = makeDeck($owner, [], ['name' => 'sabine']);
    makeDeck($owner, [], ['name' => 'sabine', 'version' => 2, 'previous_version_id' => $v1->id]);

    $this->get(route('decks.show', ['alice', 'sabine', 1]))->assertOk()
        ->assertSee(rawurlencode(route('decks.show', ['alice', 'sabine'])), false);
});

test('a private deck has no share buttons and no preview image, and the owner is told to make it public', function () {
    $owner = User::factory()->create(['name' => 'alice']);
    $leader = makeCard(['type' => 'Leader', 'front_art_path' => 'cards/ahsoka.webp']);
    makeDeck($owner, [[$leader, 1]], ['name' => 'segreto', 'is_public' => false]);

    $this->actingAs($owner)->get(route('decks.show', ['alice', 'segreto']))->assertOk()
        ->assertDontSee('Copia link')
        ->assertDontSee('og:image', false)
        ->assertSee('Rendi il mazzo pubblico');
});
