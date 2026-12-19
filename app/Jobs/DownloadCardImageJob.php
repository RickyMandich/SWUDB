<?php

namespace App\Jobs;

use App\Models\Card;
use App\Models\SystemError;
use App\Services\CardImageDownloader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Downloads ONE card image. Separate from the card job so that a network error on the image doesn't touch the card
 * and the image is retried with growing waits; if every attempt fails a SystemError is saved and the next scan tries again.
 * Scarica UNA immagine di carta. Separato dal job della carta: un errore di rete sull'immagine non tocca la carta
 * e viene ritentato con attese crescenti; se falliscono tutti i tentativi si salva un SystemError e il prossimo scan riprova.
 */
class DownloadCardImageJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public $tries = 5;

    public $backoff = [30, 120, 300, 900];

    public $timeout = 120;

    public function __construct(public string $cardId, public string $side, public string $url)
    {
        $this->onQueue(ImportCardsFromSwuApiJob::QUEUE);
    }

    public function handle(CardImageDownloader $imageDownloader): void
    {
        $card = Card::find($this->cardId);
        $column = "{$this->side}_art_path";

        if (! $card || $card->{$column}) {
            return;
        }

        $path = $imageDownloader->download($this->url, $card, $this->side);

        if (! $path) {
            throw new \RuntimeException("Il download di {$this->url} non ha restituito un path");
        }

        $card->update([$column => $path]);
    }

    public function failed(\Throwable $e): void
    {
        $card = Card::find($this->cardId);

        SystemError::create([
            'source' => CardImageDownloader::class,
            'message' => "Download immagine {$this->side} fallito per {$card?->cid} ({$card?->expansion}-{$card?->number} - {$card?->name}, {$card?->title})",
            'context' => [
                'error_message' => $e->getMessage(),
                'source_url' => $this->url,
                'side' => $this->side,
            ],
        ]);
    }
}
