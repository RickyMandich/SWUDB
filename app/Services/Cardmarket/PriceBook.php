<?php

namespace App\Services\Cardmarket;

use App\Models\CardPrice;
use Illuminate\Support\Facades\DB;

class PriceBook
{
    /**
     * For each original card, the cheapest priced printing among the card itself and its variants: any version will do
     * in a deck. Cards with no priced printing are missing from the result.
     * Per ogni carta originale, la stampa con prezzo più basso tra lei e le sue varianti: in un mazzo vale qualunque
     * versione. Le carte senza nessuna stampa con prezzo non compaiono.
     *
     * @param  iterable<string>  $originalIds
     * @return array<string, array{price: float, card_id: string, expansion: string, number: int, variant: ?string, guess: bool}>
     */
    public function cheapest(iterable $originalIds): array
    {
        $ids = collect($originalIds)->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return DB::table('cards')->join('card_prices', 'card_prices.card_id', '=', 'cards.id')
            ->where('card_prices.source', CardPrice::SOURCE)->whereNotNull('card_prices.avg7')
            ->where(fn ($q) => $q->whereIn('cards.id', $ids)->orWhereIn('cards.original_card_id', $ids))
            // a parità di prezzo vince la carta originale
            ->orderBy('card_prices.avg7')->orderByRaw('CASE WHEN cards.original_card_id IS NULL THEN 0 ELSE 1 END')->orderBy('cards.id')
            ->get(['cards.id', 'cards.original_card_id', 'cards.expansion', 'cards.number', 'cards.variant_type', 'card_prices.avg7', 'card_prices.match_status'])
            ->groupBy(fn ($row) => $row->original_card_id ?? $row->id)
            ->map(function ($rows) {
                $row = $rows->first();

                return [
                    'price' => (float) $row->avg7,
                    'card_id' => $row->id,
                    'expansion' => $row->expansion,
                    'number' => (int) $row->number,
                    'variant' => $row->original_card_id === null ? null : ($row->variant_type ?? 'Variante'),
                    'guess' => $row->match_status === CardmarketMatcher::GUESS,
                ];
            })->all();
    }

    /**
     * Total of the given quantities at the given unit prices; copies without a price are counted apart
     * Totale delle quantità ai prezzi dati; le copie senza prezzo si contano a parte
     *
     * @param  array<string, int>  $quantities  per id carta
     * @param  array<string, array{price: float}>  $prices  per id carta
     * @return array{total: float, unpriced: int}
     */
    public static function total(array $quantities, array $prices): array
    {
        $total = 0.0;
        $unpriced = 0;
        foreach ($quantities as $cardId => $quantity) {
            if (isset($prices[$cardId])) {
                $total += $prices[$cardId]['price'] * $quantity;
            } else {
                $unpriced += $quantity;
            }
        }

        return ['total' => round($total, 2), 'unpriced' => $unpriced];
    }
}
