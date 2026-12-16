<?php

namespace App\Services;

use App\Models\User;
use App\Models\WishlistCard;
use Illuminate\Support\Facades\DB;

/**
 * Fills the wishlist in bulk. Every quantity refers to the ORIGINAL card.
 * Riempie la lista desideri in blocco. Ogni quantità si riferisce alla carta ORIGINALE.
 */
class WishlistFiller
{
    /**
     * Copies to wish for each card of a deck, from the result of DeckGapCalculator::forDeck().
     * The same formula is written in JavaScript in decks/partials/wishlist-modal: change both together.
     *
     * Copie da desiderare per ogni carta di un mazzo, dal risultato di DeckGapCalculator::forDeck().
     * La stessa formula è scritta in JavaScript in decks/partials/wishlist-modal: vanno cambiate insieme.
     *
     * @param  array{missing: array<string,int>, reservedElsewhere: array<string,int>, loaned: array<string,int>, proxy: array<string,int>}  $gap
     * @param  bool  $proxy  count the copies a proxy can replace / conta le copie sostituibili con una proxy
     * @param  bool  $reserved  count the copies held by other decks / conta le copie impegnate in altri mazzi
     * @param  bool  $loaned  count the copies covered by loans / conta le copie coperte da prestiti
     * @return array<string,int> card id => copies (only positive values / solo valori positivi)
     */
    public static function fromGap(array $gap, bool $proxy, bool $reserved, bool $loaned): array
    {
        $ids = array_keys($gap['missing'] + $gap['reservedElsewhere'] + $gap['loaned']);
        $quantities = [];

        foreach ($ids as $id) {
            $missing = $gap['missing'][$id] ?? 0;
            $held = $gap['reservedElsewhere'][$id] ?? 0;
            $proxies = $gap['proxy'][$id] ?? 0;
            $proxiesOnMissing = min($proxies, $missing); // le proxy si assegnano prima alle mancanti, poi alle impegnate

            $quantity = $missing - ($proxy ? 0 : $proxiesOnMissing)
                + ($reserved ? $held - ($proxy ? 0 : $proxies - $proxiesOnMissing) : 0)
                + ($loaned ? ($gap['loaned'][$id] ?? 0) : 0);

            if ($quantity > 0) {
                $quantities[$id] = $quantity;
            }
        }

        return $quantities;
    }

    /**
     * Makes sure at least the given copies are wished: it never lowers and never sums, so repeating it changes nothing
     * Fa in modo che siano desiderate almeno le copie indicate: non abbassa e non somma, quindi ripeterlo non cambia nulla
     *
     * @param  array<string,int>  $quantities  card id => copies
     * @return int changed rows / righe cambiate
     */
    public function raise(User $user, array $quantities): int
    {
        return DB::transaction(function () use ($user, $quantities) {
            $current = WishlistCard::where('user_id', $user->id)->whereIn('card_id', array_keys($quantities))
                ->lockForUpdate()->pluck('quantity', 'card_id');
            $changed = 0;

            foreach ($quantities as $cardId => $quantity) {
                $quantity = min(65535, $quantity); // la colonna è unsignedSmallInteger
                if ($quantity > (int) ($current[$cardId] ?? 0)) {
                    WishlistCard::updateOrCreate(['user_id' => $user->id, 'card_id' => $cardId], ['quantity' => $quantity]);
                    $changed++;
                }
            }

            return $changed;
        });
    }
}
