<?php

it('returns a successful response', function () {
    $response = $this->get('/');
    $response->assertRedirect('/carte');
});

it('keeps the old dashboard address working as a redirect to the catalogue', function () {
    $this->get('/dashboard')->assertRedirect('/carte');
});

it('lets guests open the catalogue', function () {
    $this->get('/carte')->assertOk();
});
