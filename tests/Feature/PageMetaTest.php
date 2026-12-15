<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

// ---------------------------------------------------------------- titoli e anteprime

it('titles the pages and describes them for link previews', function () {
    $site = config('app.name');

    $this->get(route('cards.index'))->assertOk()
        ->assertSee("<title>Carte · {$site}</title>", false)
        ->assertSee('<meta name="description" content="Catalogo di tutte le carte', false)
        ->assertSee('<meta property="og:title" content="Carte · '.$site.'">', false);
});

it('uses the card name and art for the link preview of a card', function () {
    $card = makeCard(['name' => 'Ahsoka Tano', 'front_art_path' => 'cards/ahsoka.webp']);

    $this->get(route('cards.show', [$card->expansion, $card->number]))->assertOk()
        ->assertSee('<title>Ahsoka Tano · '.config('app.name').'</title>', false)
        ->assertSee('<meta property="og:image" content="'.url('/storage/cards/ahsoka.webp').'">', false)
        ->assertSee('twitter:card" content="summary_large_image"', false);
});

it('uses deck name and version for the title of a deck', function () {
    $user = User::factory()->create(['name' => 'alice']);
    makeDeck($user, [], ['name' => 'sabine-aggro', 'is_public' => true]);

    $this->get(route('decks.show', ['alice', 'sabine-aggro']))->assertOk()
        ->assertSee('<title>sabine-aggro · v1 · '.config('app.name').'</title>', false);
});

it('titles the login and registration pages in Italian', function () {
    $this->get(route('login'))->assertOk()->assertSee('<title>Accedi · '.config('app.name').'</title>', false);
    $this->get(route('register'))->assertOk()->assertSee('<title>Registrati · '.config('app.name').'</title>', false);
});

it('has a generic title and no image on pages that do not set one', function () {
    $this->get(route('login'))->assertDontSee('og:image', false);
});

it('gives a title to every page that uses a layout', function () {
    $missing = [];

    foreach (File::allFiles(resource_path('views')) as $file) {
        $path = $file->getPathname();

        if (str_contains($path, DIRECTORY_SEPARATOR.'components'.DIRECTORY_SEPARATOR) || str_contains($path, DIRECTORY_SEPARATOR.'layouts'.DIRECTORY_SEPARATOR)) {
            continue;
        }

        if (preg_match('/<x-(?:app|guest)-layout(\s[^>]*)?>/s', $file->getContents(), $m) && ! str_contains($m[1] ?? '', 'title=')) {
            $missing[] = $file->getRelativePathname();
        }
    }

    expect($missing)->toBe([]);
});

// ---------------------------------------------------------------- immagini pigre

it('loads the card images only when they are needed', function () {
    $missing = [];

    foreach (['card', 'deck-card-row', 'deck-cover'] as $component) {
        // via le espressioni {{ ... }}: contengono "->" e spezzerebbero il riconoscimento del tag
        $html = preg_replace('/\{\{.*?\}\}/s', '', File::get(resource_path("views/components/{$component}.blade.php")));
        preg_match_all('/<img\b[^>]*>/s', $html, $images);

        foreach ($images[0] as $image) {
            if (! str_contains($image, 'loading="lazy"')) {
                $missing[] = $component;
            }
        }
    }

    expect($missing)->toBe([]);
});
