<?php

use App\Models\User;

test('un indirizzo inesistente mostra la pagina 404 con il layout del sito', function () {
    $this->get('/non-esiste')->assertNotFound()
        ->assertSee('Pagina non trovata')
        ->assertSee(route('cards.index'))
        ->assertSee(route('legal.privacy'));
});

test('nella pagina 404 il menu riconosce chi è collegato', function () {
    $user = User::factory()->create(['name' => 'Ahsoka']);

    $this->actingAs($user)->get('/non-esiste')->assertNotFound()->assertSee('Ahsoka');
});

test('le pagine di errore del server non mostrano il menu', function () {
    $this->view('errors.500')->assertSee('Errore del server')->assertDontSee(route('decks.index'));
    $this->view('errors.503')->assertSee('Sito in manutenzione');
});

test('un accesso vietato mostra la pagina 403', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.users.index'))
        ->assertForbidden()->assertSee('Accesso negato');
});
