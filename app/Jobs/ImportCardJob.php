<?php

namespace App\Jobs;

use App\Models\Aspect;
use App\Models\Card;
use App\Models\CardTrait;
use App\Models\SystemError;
use App\Services\CardScanRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Saves ONE printing (data already mapped by SwuCardMapper and checked by the page job). Errors are saved as
 * SystemError and never stop the scan; in any case the scan is told that this card is done.
 * Salva UNA stampa (dati già mappati da SwuCardMapper e controllati dal job pagina). Gli errori diventano SystemError
 * e non fermano mai lo scan; in ogni caso lo scan viene avvisato che questa carta è finita.
 */
class ImportCardJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    /** Colori di partenza degli aspetti che mancano (quelli già a DB non si toccano). */
    public const ASPECT_COLORS = [
        'vigilance' => '#4073d4',
        'heroism' => '#ffffff',
        'aggression' => '#d30808',
        'villainy' => '#000000',
        'command' => '#0b992d',
        'cunning' => '#eb9f1c',
    ];

    public $tries = 1;

    public $timeout = 120;

    /** @param array $data  output of SwuCardMapper::map() + 'is_variant' + 'hash' */
    public function __construct(public string $runId, public array $data)
    {
        $this->onQueue(ImportCardsFromSwuApiJob::QUEUE);
    }

    public function handle(): void
    {
        $run = new CardScanRun($this->runId);
        $card = null;

        try {
            $card = $this->save($changed);
            $run->increment('processed');
            if ($changed) {
                $run->increment('changed');
            }
        } catch (\Throwable $e) {
            $data = $this->data;
            SystemError::create([
                'source' => self::class,
                'message' => 'Errore su carta '.($data['cid'] ?? '(senza identificativo)').' ('.($card?->expansion ?? $data['set']['code'] ?? 'Espansione Mancante').'-'.($card?->number ?? $data['number'] ?? 'Numero Mancante').')',
                'stack_trace' => $e->getTraceAsString(),
                'context' => [
                    'error_message' => $e->getMessage(),
                    'error_line' => $e->getLine(),
                    'error_code' => $e->getCode(),
                    'error_file' => $e->getFile(),
                    'data' => $data,
                ],
            ]);
            Log::warning("Errore nell'elaborazione della carta {$data['cid']}: {$e->getMessage()}");
        }

        $run->cardFinished();
        $run->reportProgress();
    }

    /** If the job dies (timeout, memory) the scan must not stay open forever: the card is reported and counted as finished */
    public function failed(\Throwable $e): void
    {
        SystemError::create([
            'source' => self::class,
            'message' => 'Errore su carta '.($this->data['cid'] ?? '(senza identificativo)').' ('.($this->data['set']['code'] ?? 'Espansione Mancante').'-'.($this->data['number'] ?? 'Numero Mancante').')',
            'stack_trace' => $e->getTraceAsString(),
            'context' => ['error_message' => $e->getMessage(), 'data' => $this->data],
        ]);

        (new CardScanRun($this->runId))->cardFinished();
    }

    /** Saves the card; $changed tells whether an existing card changed name, subtitle, rarity or texts */
    private function save(?bool &$changed): Card
    {
        $data = $this->data;
        $cid = $data['cid'];

        // Prima l'id nuovo, poi il vecchio cardUid (legacyUid): così le carte già a DB non si duplicano
        $card = $data['swu_id'] ? Card::where('swu_id', $data['swu_id'])->first() : null;
        $card ??= Card::where('cid', $cid)->first();

        // stesso legacyUid ma già legato a un'altra stampa: è una stampa diversa, non la stessa carta
        if ($card && $card->swu_id && $card->swu_id !== $data['swu_id']) {
            $card = null;
            $cid = substr((string) $data['swu_id'], -10);
        }

        $card ??= new Card;
        $isNew = ! $card->exists;

        // l'espansione resta quella che la carta ha già: dal suo codice dipende l'id della carta (mazzi, collezione, desideri)
        $expansionCode = $isNew ? $data['set']['code'] : $card->expansion;

        $variantAttributes = [];
        if ($data['is_variant']) {
            $variantAttributes = [
                'original_card_id' => $this->resolveOriginalCardId($data),
                'variant_type' => $data['variant_type'],
                'variant_code' => $data['variant_code'],
            ];
        }

        // fill + save (e non updateOrCreate): release_date è la data di inserimento nel sito,
        // si scrive solo quando la carta nasce e non cambia nelle riscansioni successive.
        $card->fill(
            $variantAttributes + ($isNew ? ['cid' => $cid] : []) + [
                'swu_id' => $data['swu_id'],
                'swu_hash' => $data['hash'] ?? null,
                'expansion' => $expansionCode,
                'number' => $data['number'],
                'unique_card' => $data['unique_card'],
                'name' => $data['name'],
                'title' => $data['title'],
                'type' => $data['type'],
                'rarity' => $data['rarity'],
                'cost' => $data['cost'],
                'health' => $data['health'],
                'power' => $data['power'],
                'text' => $data['text'],
                'deploy_text' => $data['deploy_text'],
                'arena' => $data['arena'],
                'artist' => $data['artist'] ?? $card->artist,
                'max_copies' => $data['number'] == 256 && $expansionCode == 'JTL' ? 15 : null,
            ]
        );
        if ($isNew) {
            $card->release_date = Carbon::now()->toDateString();
        }
        $changed = ! $isNew && $this->hasMeaningfulChange($card);
        $card->save();

        $this->syncAspectsAndTraits($card, $data);
        $this->queueImages($card, $data);

        Log::debug("Carta {$cid} ({$card->id}) elaborata");

        return $card;
    }

    /**
     * Whether name, subtitle, rarity or texts really changed: null and '', surrounding spaces and empty paragraphs don't count.
     * Se nome, sottotitolo, rarità o testi sono davvero cambiati: null e '', spazi ai bordi e paragrafi vuoti non contano.
     */
    private function hasMeaningfulChange(Card $card): bool
    {
        $normalize = fn ($value) => trim(str_replace('<p></p>', '', (string) $value));

        foreach (['name', 'title', 'rarity', 'text', 'deploy_text'] as $field) {
            if ($card->isDirty($field) && $normalize($card->getOriginal($field)) !== $normalize($card->{$field})) {
                Log::info("Carta {$card->cid}: {$field} cambiato", [
                    'prima' => Str::limit($normalize($card->getOriginal($field)), 120),
                    'dopo' => Str::limit($normalize($card->{$field}), 120),
                ]);

                return true;
            }
        }

        return false;
    }

    private function syncAspectsAndTraits(Card $card, array $data): void
    {
        $aspectIds = collect($data['aspects'])
            ->values()
            ->mapWithKeys(function ($aspectData, $index) {
                return [self::findOrCreateAspect($aspectData)->id => ['position' => $index]];
            });

        $card->aspects()->sync($aspectIds);

        $traitNames = collect($data['traits'])->unique()->values();

        $traitNames->each(fn ($name) => CardTrait::firstOrCreate(['name' => $name]));

        $card->traits()->sync($traitNames);
    }

    /** Non updateOrCreate: la nuova API non dà colore né ordine, quelli già a DB non si toccano */
    public static function findOrCreateAspect(array $aspectData): Aspect
    {
        return Aspect::where('name', $aspectData['name'])->first() ?? Aspect::create([
            'name' => $aspectData['name'],
            'color' => self::ASPECT_COLORS[$aspectData['slug'] ?? ''] ?? '#808080',
            'order' => (Aspect::max('order') ?? 0) + 1,
            'slug' => Str::slug($aspectData['slug'] ?? $aspectData['name']),
        ]);
    }

    private function queueImages(Card $card, array $data): void
    {
        if (self::skipsImages($data)) {
            return;
        }

        foreach (array_filter(['front' => $data['front_url'], 'back' => $data['back_url']]) as $side => $url) {
            if (! $card->{"{$side}_art_path"}) {
                DownloadCardImageJob::dispatch($card->id, $side, $url);
            }
        }
    }

    /** Con SWU_VARIANT_IMAGES=false le varianti non scaricano le immagini */
    public static function skipsImages(array $data): bool
    {
        return $data['is_variant'] && ! config('services.swu.variant_images');
    }

    /**
     * Finds the original card a variant belongs to: the default printing of the same card first, then the card UID
     * Trova la carta originale di una variante: prima la stampa predefinita della stessa carta, poi l'UID della carta
     */
    private function resolveOriginalCardId(array $data): string
    {
        foreach ($data['original_uids'] as $originalCid) {
            $originalId = Card::where('cid', $originalCid)->whereNull('original_card_id')->value('id');

            if ($originalId) {
                return $originalId;
            }
        }

        $tried = implode(', ', $data['original_uids']) ?: '(nessuno)';

        throw new \RuntimeException("Carta originale non trovata (UID cercati: {$tried}): gli originali sono stati importati?");
    }
}
