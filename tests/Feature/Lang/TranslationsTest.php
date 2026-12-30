<?php

use App\Enums\DeckFormat;
use Illuminate\Support\Facades\File;

/**
 * Frasi scritte direttamente in italiano nelle viste: valgono "così come sono", non servono in lang/it.json.
 * Una frase inglese nuova NON va aggiunta qui: va tradotta in lang/it.json.
 */
const ITALIAN_ORIGINALS = [
    'Carte', 'Collezione', 'Desideri', 'Gestione errori', 'Gestione espansioni', 'Gestione prezzi', 'Gestione utenti', 'Mazzi', 'Ultime uscite',
];

/**
 * @return array<int, string> chiavi usate con __() / trans() nelle viste e nel codice
 */
function usedTranslationKeys(): array
{
    $keys = [];
    $files = collect(File::allFiles(resource_path('views')))->merge(File::allFiles(app_path()));

    foreach ($files as $file) {
        if (str_contains($file->getPathname(), 'components'.DIRECTORY_SEPARATOR.'bladewind')) {
            continue; // componenti del pacchetto: hanno le loro traduzioni
        }

        preg_match_all('/(?:__|trans)\(\s*(\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/s', $file->getContents(), $m);

        foreach ($m[0] as $i => $_) {
            $raw = $m[2][$i] !== '' ? $m[2][$i] : $m[3][$i];
            $keys[] = stripslashes($raw);
        }
    }

    return array_values(array_unique(array_filter($keys)));
}

it('ships a valid Italian translation file and uses Italian as site language', function () {
    expect(config('app.locale'))->toBe('it');

    $json = json_decode(File::get(lang_path('it.json')), true, flags: JSON_THROW_ON_ERROR);
    expect($json)->toBeArray()->not->toBeEmpty();
});

it('translates every string used in views and code', function () {
    $json = json_decode(File::get(lang_path('it.json')), true);
    $missing = [];

    foreach (usedTranslationKeys() as $key) {
        if (str_contains($key, '::')) {
            continue;
        }

        if (preg_match('/^[a-z_]+(\.[a-z_]+)+$/', $key)) {
            if (trans($key) === $key) {
                $missing[] = $key;
            }

            continue;
        }

        if (! array_key_exists($key, $json) && ! in_array($key, ITALIAN_ORIGINALS, true)) {
            $missing[] = $key;
        }
    }

    expect(count(usedTranslationKeys()))->toBeGreaterThan(40);
    expect($missing)->toBe([]);
});

it('translates the messages sent by the framework', function () {
    // Vengono da laravel-lang: se falliscono, lanciare `php artisan lang:add it` e fare il commit di lang/
    foreach (['Verify Email Address', 'Reset Password Notification', 'Hello!', 'Regards,'] as $key) {
        expect(__($key))->not->toBe($key);
    }

    expect(trans('validation.required', ['attribute' => 'nome']))->toContain('nome')->not->toContain('required')->not->toContain('validation.')
        ->and(trans('auth.failed'))->not->toBe('auth.failed')
        ->and(trans('passwords.sent'))->not->toBe('passwords.sent');
});

it('has a name in Italian for every deck format', function () {
    foreach (DeckFormat::cases() as $case) {
        expect($case->label())->not->toBe('')->not->toContain('_');
    }

    expect(DeckFormat::TwinSuns->label())->toBe('Twin Suns');
});

it('shows validation errors in Italian', function () {
    $this->post('/login', ['email' => 'non-una-email', 'password' => ''])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->not->toContain('validation.')->not->toContain(' must ');
});
