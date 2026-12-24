<?php

namespace App\Console\Commands;

use App\Services\CardThumbnails;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateCardThumbnails extends Command
{
    /** Secondi minimi tra due modifiche del messaggio di avanzamento su Telegram */
    private const PROGRESS_INTERVAL_SECONDS = 10;

    protected $signature = 'cards:thumbnails {--force : Rigenera anche le miniature già presenti}';

    protected $description = 'Crea le miniature WebP delle immagini delle carte';

    public function handle(CardThumbnails $thumbnails, TelegramService $telegram): int
    {
        $force = (bool) $this->option('force');

        // prima si contano quelle da fare: serve per la percentuale, e se non ce ne sono non si avvisa nessuno
        $pending = collect(Storage::disk('public')->allFiles('cards'))
            ->filter(fn (string $file) => preg_match('/\.(png|jpe?g|webp)$/i', $file) === 1)
            ->filter(fn (string $file) => $force || $thumbnails->isStale($file))
            ->sort(SORT_NATURAL)
            ->values();

        $total = $pending->count();

        if ($total === 0) {
            $this->info('Miniature create: 0, errori: 0');

            return self::SUCCESS;
        }

        // le immagini stanno in cards/{espansione}/...
        $byExpansion = $pending->groupBy(fn (string $file) => explode('/', $file)[1] ?? '?');
        $chatId = config('services.telegram.admin_chat_id');
        $messageId = $telegram->sendMessage($chatId, "Miniature: {$total} da creare...")->messageId;
        $lastEdit = Carbon::now();

        $done = 0;
        $created = 0;
        $failed = 0;
        $set = 0;

        foreach ($byExpansion as $expansion => $files) {
            $set++;

            foreach ($files->values() as $index => $file) {
                $done++;
                $percent = intdiv($done * 100, $total);

                try {
                    $created += (int) $thumbnails->generate($file, $force);
                    Log::info("Miniatura {$done}/{$total} ({$percent}%): {$file}");
                } catch (\Throwable $e) {
                    $failed++;
                    Log::warning("Miniatura {$done}/{$total} ({$percent}%) non creata: {$file}: {$e->getMessage()}");
                    $this->warn($e->getMessage());
                }

                if ($lastEdit->diffInSeconds(Carbon::now(), true) >= self::PROGRESS_INTERVAL_SECONDS) {
                    $inSet = $index + 1;
                    $telegram->editMessage($chatId, $messageId, implode("\n", [
                        "Miniature: {$percent}% ({$done}/{$total})",
                        "Espansione {$expansion} ({$set} di {$byExpansion->count()}): {$inSet}/{$files->count()}",
                        "Errori: {$failed}",
                    ]));
                    $lastEdit = Carbon::now();
                }
            }
        }

        $summary = "Miniature create: {$created}, errori: {$failed}";

        // si cancella l'avanzamento così il riepilogo arriva come notifica
        $telegram->deleteMessage($chatId, $messageId);
        $telegram->sendMessage($chatId, $summary);
        $this->info($summary);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
