<?php

namespace App\Services\Cardmarket;

use App\Models\CardPrice;
use App\Models\SystemError;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Downloads the Cardmarket files, pairs new cards with products and refreshes the prices. It never writes `cards`,
 * and a missing value never erases a price already saved.
 * Scarica i file Cardmarket, abbina le carte nuove ai prodotti e aggiorna i prezzi. Non scrive mai in `cards`, e un
 * valore mancante non cancella mai un prezzo già salvato.
 */
class CardmarketPriceUpdater
{
    /** Ultimo esito, mostrato nella pagina admin / last outcome, shown in the admin page */
    public const STATUS_KEY = 'cardmarket:status';

    /** Pagina dei nomi inglesi da cui ripartire se la lettura si interrompe / where to resume the names from */
    public const NAMES_PAGE_KEY = 'cardmarket:names-page';

    /** Le due liste di Cardmarket più le nostre carte stanno strette nei 128 MB di default */
    private const MEMORY_LIMIT = '256M';

    public function __construct(private EnglishCardNames $englishNames, private CardmarketMatcher $matcher) {}

    /**
     * @param  bool  $rematch  rifà tutti gli abbinamenti non manuali / redo every non manual pairing
     * @param  int|null  $namesSeconds  tempo massimo per leggere i nomi inglesi (null = senza limite); se non basta
     *                                  l'esito ha `pending` e la prossima chiamata riprende da dove si è fermata
     * @return array<string, mixed> l'esito salvato
     */
    public function update(bool $rematch = false, ?int $namesSeconds = null): array
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < ini_parse_quantity(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }

        try {
            $status = $this->run($rematch, $namesSeconds);
        } catch (\Throwable $e) {
            SystemError::create([
                'source' => self::class,
                'message' => 'Aggiornamento prezzi Cardmarket non riuscito (restano gli ultimi prezzi validi)',
                'stack_trace' => $e->getTraceAsString(),
                'context' => ['error_message' => $e->getMessage()],
            ]);
            Cache::forever(self::STATUS_KEY, ['at' => now()->toIso8601String(), 'error' => $e->getMessage()] + (array) Cache::get(self::STATUS_KEY));

            throw $e;
        }

        Cache::forever(self::STATUS_KEY, $status);
        Log::info('Prezzi Cardmarket aggiornati', $status);

        return $status;
    }

    /**
     * Pairing chosen by hand (null product = "no product"), with the price of the last downloaded price guide.
     * Abbinamento scelto a mano (prodotto null = "nessun prodotto"), col prezzo dell'ultimo listino scaricato.
     */
    public function assign(CardPrice $price, ?int $productId, ?string $finish): void
    {
        $avg7 = null;
        if ($productId !== null) {
            $column = $finish === CardmarketMatcher::FOIL ? 'avg7_foil' : 'avg7';
            $avg7 = DB::table('cardmarket_products')->where('id', $productId)->value($column);
        }
        $priceDate = Cache::get(self::STATUS_KEY)['price_date'] ?? null;
        $samePrice = $price->product_id === $productId && $price->finish === ($productId === null ? null : $finish);

        $changes = [
            'product_id' => $productId,
            'finish' => $productId === null ? null : $finish,
            'match_status' => CardPrice::MANUAL,
        ];
        if ($avg7 !== null) {
            $changes += ['avg7' => (float) $avg7, 'priced_at' => $priceDate ? Carbon::parse($priceDate) : now()];
        } elseif (! $samePrice) {
            $changes += ['avg7' => null, 'priced_at' => null];
        }

        $price->update($changes);
    }

    /** Ridà la riga all'abbinamento automatico / hands the row back to the automatic pairing */
    public function release(CardPrice $price): void
    {
        $price->update(['product_id' => null, 'finish' => null, 'match_status' => CardPrice::UNMATCHED, 'avg7' => null, 'priced_at' => null]);
    }

    private function run(bool $rematch, ?int $namesSeconds): array
    {
        [$products, $guides, $priceDate] = $this->download();

        $this->saveCatalogue($products, $guides);

        // un problema sull'API delle carte non deve fermare i prezzi delle carte già abbinate
        $warning = null;
        $complete = false;
        $pending = false;
        try {
            $complete = $this->addMissingRows($namesSeconds === null ? null : microtime(true) + $namesSeconds);
            if (! $complete) {
                $pending = true;
                $warning = 'Lettura dei nomi inglesi in corso (pagina '.Cache::get(self::NAMES_PAGE_KEY).'): gli abbinamenti partono quando è finita.';
            }
        } catch (\Throwable $e) {
            $warning = $e->getMessage();
            Log::warning('Prezzi Cardmarket: nomi inglesi non disponibili', ['error' => $warning]);
        }

        // con i nomi a metà i conteggi per nome sarebbero sbagliati, e un abbinamento dedotto poi resta
        if ($complete) {
            $this->pair($rematch);
        }
        $priced = $this->refreshPrices($priceDate);

        $counts = CardPrice::where('source', CardPrice::SOURCE)->selectRaw('match_status, COUNT(*) as total')
            ->groupBy('match_status')->pluck('total', 'match_status')->all();

        return [
            'at' => now()->toIso8601String(),
            'price_date' => $priceDate->toIso8601String(),
            'products' => count($products),
            'priced' => $priced,
            'matches' => $counts,
            'error' => $warning,
            'pending' => $pending,
        ];
    }

    /** @return array{0: list<array>, 1: array<int, array>, 2: Carbon} prodotti, price guide per idProduct, data del listino */
    private function download(): array
    {
        $get = function (string $url): array {
            $response = Http::timeout(120)->retry(3, 3000, throw: false)->get($url);
            if ($response->failed() || ! is_array($response->json())) {
                throw new \RuntimeException("Download non riuscito ({$response->status()}): {$url}");
            }

            return $response->json();
        };

        $catalogue = $get(config('services.cardmarket.products_url'));
        $guide = $get(config('services.cardmarket.price_guide_url'));
        $products = $catalogue['products'] ?? [];
        $guides = array_column($guide['priceGuides'] ?? [], null, 'idProduct');

        // un file vuoto o dimezzato è quasi certamente un file rotto: meglio non toccare niente
        $known = DB::table('cardmarket_products')->count();
        if ($products === [] || $guides === [] || count($products) < $known / 2) {
            throw new \RuntimeException('File Cardmarket vuoti o incompleti: '.count($products).' prodotti, '.count($guides).' prezzi');
        }

        return [$products, $guides, isset($guide['createdAt']) ? Carbon::parse($guide['createdAt'])->setTimezone(config('app.timezone')) : now()];
    }

    private function saveCatalogue(array $products, array $guides): void
    {
        $value = fn (mixed $v): ?float => (float) $v > 0 ? (float) $v : null;

        foreach (array_chunk($products, 500) as $chunk) {
            DB::table('cardmarket_products')->upsert(array_map(function (array $p) use ($guides, $value) {
                $guide = $guides[$p['idProduct']] ?? [];

                return [
                    'id' => $p['idProduct'],
                    'expansion_id' => $p['idExpansion'],
                    'name' => $p['name'],
                    'name_key' => CardmarketMatcher::nameKey($p['name']),
                    'finishes' => implode(',', CardmarketMatcher::finishes($guide)),
                    'avg7' => $value($guide['avg7'] ?? null),
                    'avg7_foil' => $value($guide['avg7-foil'] ?? null),
                ];
            }, $chunk), ['id'], ['expansion_id', 'name', 'name_key', 'finishes', 'avg7', 'avg7_foil']);
        }

        // le espansioni nuove compaiono nella pagina admin, senza set finché qualcuno non li indica
        DB::table('cardmarket_expansions')->insertOrIgnore(
            collect($products)->pluck('idExpansion')->unique()->map(fn ($id) => ['id' => $id, 'set_codes' => ''])->values()->all()
        );
    }

    /**
     * Creates the price row (with the English name) of the cards that don't have one, saving it page by page. The
     * English API is read only then, and only until every card is found.
     * Crea la riga prezzo (col nome inglese) delle carte che non l'hanno, salvando pagina per pagina. L'API in inglese
     * si legge solo in quel caso, e solo finché non si sono trovate tutte le carte.
     *
     * @return bool false se il tempo è finito prima / false when time ran out
     */
    private function addMissingRows(?float $deadline): bool
    {
        $missing = DB::table('cards')
            ->leftJoin('card_prices', fn ($join) => $join->on('card_prices.card_id', '=', 'cards.id')->where('card_prices.source', CardPrice::SOURCE))
            ->where(fn ($q) => $q->whereNull('card_prices.id')->orWhereNull('card_prices.name_en'))
            ->get(['cards.id', 'cards.swu_id', 'cards.cid'])
            ->keyBy('id');

        if ($missing->isEmpty()) {
            Cache::forget(self::NAMES_PAGE_KEY);

            return true;
        }

        $from = (int) Cache::get(self::NAMES_PAGE_KEY, 1);

        foreach ($this->englishNames->pages($from) as $page => ['last' => $last, 'names' => $names]) {
            $found = [];
            foreach ($missing as $card) {
                $name = $names['swu_id'][$card->swu_id] ?? $names['cid'][$card->cid] ?? null;
                if ($name !== null) {
                    $found[$card->id] = $name;
                }
            }
            $this->saveNames($found);
            $missing->forget(array_keys($found));

            if ($missing->isEmpty() || $page >= $last) {
                break;
            }
            Cache::forever(self::NAMES_PAGE_KEY, $page + 1);
            if ($deadline !== null && microtime(true) >= $deadline) {
                return false;
            }
        }

        Cache::forget(self::NAMES_PAGE_KEY);
        // '' = l'API non conosce la carta: non la si richiede ogni giorno. Solo dopo un giro intero dalla prima pagina
        if ($from === 1) {
            $this->saveNames($missing->map(fn () => '')->all());
        }

        return true;
    }

    /** @param  array<string, string>  $names  id carta => nome inglese */
    private function saveNames(array $names): void
    {
        $now = now();

        foreach (array_chunk($names, 500, true) as $chunk) {
            DB::table('card_prices')->upsert(array_map(fn ($id, string $name) => [
                'card_id' => (string) $id,
                'source' => CardPrice::SOURCE,
                'name_en' => $name,
                'match_status' => CardPrice::UNMATCHED,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_keys($chunk), $chunk), ['card_id', 'source'], ['name_en', 'updated_at']);
        }
    }

    private function pair(bool $rematch): void
    {
        $rows = DB::table('card_prices')->join('cards', 'cards.id', '=', 'card_prices.card_id')
            ->where('card_prices.source', CardPrice::SOURCE)
            ->get(['card_prices.card_id', 'card_prices.name_en', 'card_prices.product_id', 'card_prices.finish', 'card_prices.match_status',
                'cards.expansion', 'cards.number', 'cards.variant_code']);

        $manual = $rows->where('match_status', CardPrice::MANUAL);
        $taken = $manual->whereNotNull('product_id')->mapWithKeys(fn ($r) => ["{$r->product_id}|{$r->finish}" => true])->all();

        $cards = $rows->where('match_status', '!=', CardPrice::MANUAL)->where('name_en', '!=', '')->whereNotNull('name_en')
            ->map(fn ($r) => [
                'id' => $r->card_id,
                'set' => $r->expansion,
                'number' => (int) $r->number,
                'name' => CardmarketMatcher::nameKey($r->name_en),
                'foil' => CardmarketMatcher::isFoil($r->variant_code),
            ])->values()->all();

        $products = DB::table('cardmarket_products')->get(['id', 'expansion_id', 'name_key', 'finishes'])
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'expansion' => (int) $p->expansion_id,
                'name' => $p->name_key,
                'finishes' => array_values(array_filter(explode(',', $p->finishes))),
            ])->all();

        $declared = DB::table('cardmarket_expansions')->where('set_codes', '!=', '')->pluck('set_codes', 'id')
            ->map(fn (string $codes) => explode(',', $codes))->all();

        $matches = $this->matcher->match($cards, $products, $declared, $taken);
        $current = $rows->keyBy('card_id');

        foreach ($cards as $card) {
            $row = $current[$card['id']];
            // gli abbinamenti già fatti restano: si rifanno solo su richiesta
            if (! $rematch && $row->match_status !== CardPrice::UNMATCHED) {
                continue;
            }

            $match = $matches[$card['id']] ?? ['product_id' => null, 'finish' => null, 'status' => CardPrice::UNMATCHED];
            $samePrice = (int) $row->product_id === (int) $match['product_id'] && $row->finish === $match['finish'];
            if ($samePrice && $row->match_status === $match['status']) {
                continue;
            }

            CardPrice::where('card_id', $card['id'])->where('source', CardPrice::SOURCE)->update([
                'product_id' => $match['product_id'],
                'finish' => $match['finish'],
                'match_status' => $match['status'],
                // il prezzo di un altro prodotto non vale più
            ] + ($samePrice ? [] : ['avg7' => null, 'priced_at' => null]));
        }
    }

    /** @return int quante stampe hanno ricevuto un prezzo dal listino di oggi */
    private function refreshPrices(Carbon $priceDate): int
    {
        $priced = 0;

        foreach ([CardmarketMatcher::NORMAL => 'avg7', CardmarketMatcher::FOIL => 'avg7_foil'] as $finish => $column) {
            $priced += DB::table('card_prices')
                ->where('source', CardPrice::SOURCE)->where('finish', $finish)
                ->whereIn('product_id', DB::table('cardmarket_products')->whereNotNull($column)->select('id'))
                ->update([
                    'avg7' => DB::raw("(SELECT p.{$column} FROM cardmarket_products p WHERE p.id = card_prices.product_id)"),
                    'priced_at' => $priceDate,
                    'updated_at' => now(),
                ]);
        }

        return $priced;
    }
}
