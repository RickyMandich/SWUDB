<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Miniature WebP delle immagini delle carte, usate da griglie, righe e copertine.
 * Stanno in thumbs/cards/... sul disk pubblico; gli originali non vengono toccati.
 */
class CardThumbnails
{
    /** Lato lungo massimo in pixel (le varianti dell'API sono già 300x419) */
    public const MAX_SIDE = 420;

    private const QUALITY = 80;

    public static function path(string $original): string
    {
        return 'thumbs/'.preg_replace('/\.\w+$/', '.webp', $original);
    }

    /** URL della miniatura; se non esiste (ancora) quello dell'originale */
    public static function url(?string $original): ?string
    {
        if (! $original) {
            return null;
        }

        $thumb = self::path($original);

        return asset('storage/'.(Storage::disk('public')->exists($thumb) ? $thumb : $original));
    }

    /** La miniatura manca o l'originale è più recente */
    public function isStale(string $original): bool
    {
        $disk = Storage::disk('public');
        $thumb = self::path($original);

        return ! $disk->exists($thumb) || $disk->lastModified($thumb) < $disk->lastModified($original);
    }

    /**
     * Crea la miniatura se manca o se l'originale è più recente.
     *
     * @return bool true se la miniatura è stata scritta
     */
    public function generate(string $original, bool $force = false): bool
    {
        $disk = Storage::disk('public');
        $thumb = self::path($original);

        if (! $force && ! $this->isStale($original)) {
            return false;
        }

        $image = @imagecreatefromstring($disk->get($original));

        if ($image === false) {
            throw new \RuntimeException("Immagine non leggibile: {$original}");
        }

        // i PNG dell'API usano la palette: serve il truecolor, mantenendo la trasparenza
        imagepalettetotruecolor($image);

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = (int) round($width * $scale);
        $newHeight = (int) round($height * $scale);

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($resized, null, self::QUALITY);
        $data = ob_get_clean();

        // scrittura su file temporaneo e poi rename: nginx non deve mai servire un file a metà
        $temporary = $thumb.'.'.getmypid().'.tmp';

        return $disk->put($temporary, $data) && $disk->move($temporary, $thumb);
    }
}
