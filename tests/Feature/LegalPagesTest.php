<?php

use App\Models\User;

// Piano 44: footer legale, pagine GDPR/cookie/note legali, versione, nessuna richiesta a domini esterni.

it('il footer compare con disclaimer, link legali e versione per ospiti e utenti', function () {
    config(['app.version' => '9.8.7']);

    $pages = [route('cards.index'), route('login')];
    foreach ($pages as $url) {
        $this->get($url)->assertOk()
            ->assertSee('fan made')
            ->assertSee('non è affiliato', false)
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.cookie'), false)
            ->assertSee(route('legal.notes'), false)
            ->assertSee('Versione 9.8.7');
    }

    $this->actingAs(User::factory()->create())->get(route('cards.index'))->assertOk()->assertSee('Versione 9.8.7');
});

it('le tre pagine legali sono pubbliche e hanno i riferimenti attesi', function () {
    config(['legal.controller' => 'unlimiteddb', 'legal.contact_email' => 'privacy@example.test']);

    $this->get(route('legal.privacy'))->assertOk()->assertSee('GDPR')->assertSee('unlimiteddb')->assertSee('privacy@example.test')->assertSee('Garante');
    $this->get(route('legal.cookie'))->assertOk()->assertSee('cookie tecnici')->assertSee('XSRF-TOKEN');
    $this->get(route('legal.notes'))->assertOk()->assertSee('Non è affiliato', false)->assertSee('marchi');
});

it('la privacy policy dice che il contatto non è impostato finché manca LEGAL_CONTACT_EMAIL', function () {
    config(['legal.contact_email' => null]);

    $this->get(route('legal.privacy'))->assertOk()->assertSee('non ancora impostato');
});

it('nessuna pagina carica risorse da domini esterni', function () {
    $html = $this->get(route('cards.index'))->getContent().$this->get(route('login'))->getContent();

    expect($html)->not->toContain('fonts.bunny.net')->not->toContain('cdnjs')->not->toContain('jsdelivr');
    expect(file_get_contents(resource_path('views/decks/partials/statistics.blade.php')))->not->toContain('cdnjs');
});
