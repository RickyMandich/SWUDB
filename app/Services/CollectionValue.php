<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What a collection is worth: every owned copy at the price of its exact printing (variants have their own).
 * Quanto vale una collezione: ogni copia posseduta al prezzo della sua stampa esatta (le varianti hanno il loro).
 */
class CollectionValue
{
    /** Quante carte nella classifica / how many cards in the ranking */
    public const TOP = 20;

    /**
     * @return array{total: float, copies: int, priced: int, unpriced: int, top: Collection, expansions: Collection, rarities: Collection}
     */
    public function for(User $user): array
    {
        $rows = $user->collectionCards()->where('quantity', '>', 0)->with('card.price')->get()
            ->filter(fn ($row) => $row->card !== null)
            ->map(fn ($row) => [
                'card' => $row->card,
                'quantity' => (int) $row->quantity,
                'price' => $row->card->price?->avg7,
                'value' => $row->card->price?->avg7 === null ? null : round($row->card->price->avg7 * $row->quantity, 2),
                'guess' => $row->card->price?->match_status === 'guess',
            ])->values();

        $priced = $rows->whereNotNull('price');
        $group = fn (string $attribute) => $priced->groupBy(fn ($row) => $row['card']->{$attribute} ?? '—')
            ->map(fn (Collection $group) => ['copies' => $group->sum('quantity'), 'value' => round($group->sum('value'), 2)])
            ->sortByDesc('value');

        return [
            'total' => round($priced->sum('value'), 2),
            'copies' => $rows->sum('quantity'),
            'priced' => $priced->sum('quantity'),
            'unpriced' => $rows->whereNull('price')->sum('quantity'),
            'top' => $priced->sortByDesc('price')->take(self::TOP)->values(),
            'expansions' => $group('expansion'),
            'rarities' => $group('rarity'),
        ];
    }
}
