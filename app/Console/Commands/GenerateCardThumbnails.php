<?php

namespace App\Console\Commands;

use App\Services\CardThumbnails;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateCardThumbnails extends Command
{
    protected $signature = 'cards:thumbnails {--force : Rigenera anche le miniature già presenti}';

    protected $description = 'Crea le miniature WebP delle immagini delle carte';

    public function handle(CardThumbnails $thumbnails): int
    {
        $created = 0;
        $failed = 0;

        foreach (Storage::disk('public')->allFiles('cards') as $file) {
            if (! preg_match('/\.(png|jpe?g|webp)$/i', $file)) {
                continue;
            }

            try {
                $created += (int) $thumbnails->generate($file, (bool) $this->option('force'));
            } catch (\Throwable $e) {
                $failed++;
                $this->warn($e->getMessage());
            }
        }

        $this->info("Miniature create: {$created}, errori: {$failed}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
