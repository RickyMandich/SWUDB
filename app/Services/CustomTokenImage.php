<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Immagini dei token personali: controllo della proporzione di una carta e salvataggio
 * in JPEG alla dimensione di stampa (63×88 mm a 300 dpi), in verticale o in orizzontale.
 */
class CustomTokenImage
{
    /** Lato corto e lato lungo in pixel: 63×88 mm a 300 dpi */
    public const SHORT_SIDE = 744;

    public const LONG_SIDE = 1039;

    /** Scarto ammesso sulla proporzione 63:88 */
    private const TOLERANCE = 0.03;

    public static function hasCardRatio(int $width, int $height): bool
    {
        if ($width <= 0 || $height <= 0) {
            return false;
        }

        $ratio = min($width, $height) / max($width, $height);

        return abs($ratio - 63 / 88) <= (63 / 88) * self::TOLERANCE;
    }

    /**
     * Salva l'immagine sul disk pubblico in tokens/{utente}/ e restituisce il percorso.
     * La trasparenza diventa bianco; il file è riscritto da zero (niente metadati della foto).
     */
    public function store(UploadedFile $file, int $userId): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw new \RuntimeException('Immagine non leggibile');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        [$newWidth, $newHeight] = $width > $height ? [self::LONG_SIDE, self::SHORT_SIDE] : [self::SHORT_SIDE, self::LONG_SIDE];

        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($target, null, 90);
        $data = ob_get_clean();

        $path = "tokens/{$userId}/".Str::uuid().'.jpg';

        if (! Storage::disk('public')->put($path, $data)) {
            throw new \RuntimeException('Salvataggio dell\'immagine non riuscito');
        }

        return $path;
    }
}
