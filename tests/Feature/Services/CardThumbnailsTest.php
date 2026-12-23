<?php

use App\Services\CardThumbnails;
use Illuminate\Support\Facades\Storage;

function pngCard(int $width, int $height): string
{
    $image = imagecreate($width, $height);
    imagecolorallocate($image, 10, 20, 30);
    ob_start();
    imagepng($image);

    return ob_get_clean();
}

beforeEach(fn () => Storage::fake('public'));

it('crea una miniatura WebP con il lato lungo ridotto', function () {
    Storage::disk('public')->put('cards/SOR/1-front.png', pngCard(1000, 716));

    expect(app(CardThumbnails::class)->generate('cards/SOR/1-front.png'))->toBeTrue();

    $info = getimagesizefromstring(Storage::disk('public')->get('thumbs/cards/SOR/1-front.webp'));
    expect($info[0])->toBe(420)->and($info[1])->toBe(301)->and($info['mime'])->toBe('image/webp');
});

it('usa l\'originale finché la miniatura non esiste', function () {
    Storage::disk('public')->put('cards/SOR/1-front.png', pngCard(300, 419));

    expect(CardThumbnails::url('cards/SOR/1-front.png'))->toEndWith('/storage/cards/SOR/1-front.png');

    $this->artisan('cards:thumbnails')->assertSuccessful();

    expect(CardThumbnails::url('cards/SOR/1-front.png'))->toEndWith('/storage/thumbs/cards/SOR/1-front.webp')
        ->and(CardThumbnails::url(null))->toBeNull()
        ->and(app(CardThumbnails::class)->generate('cards/SOR/1-front.png'))->toBeFalse();
});
