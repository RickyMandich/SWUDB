<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;
use App\Models\WishlistCard;
use Illuminate\Support\Carbon;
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

    /**
     * For every deck card: owned + wished = target, or (owned >= target and wished = 0). Wished quantities are rewritten, also downwards.
     * Every version of a card counts as owned. A target of 0 leaves that kind of card untouched.
     *
     * Per ogni carta da mazzo: possedute + desiderate = obiettivo, oppure (possedute >= obiettivo e desiderate = 0). Le quantità desiderate vengono riscritte, anche al ribasso.
     * Ogni versione di una carta conta come posseduta. Con obiettivo 0 quel tipo di carta non viene toccato.
     *
     * @return int cards wished after the fill / carte desiderate dopo il completamento
     */
    public function fill(User $user, int $copies, int $leaderBaseCopies): int
    {
        return DB::transaction(function () use ($user, $copies, $leaderBaseCopies) {
            $owned = DB::table('collection_cards')
                ->join('cards', 'cards.id', '=', 'collection_cards.card_id')
                ->where('collection_cards.user_id', $user->id)
                ->selectRaw('COALESCE(cards.original_card_id, cards.id) as base_id, SUM(collection_cards.quantity) as qty')
                ->groupByRaw('COALESCE(cards.original_card_id, cards.id)')
                ->pluck('qty', 'base_id');

            $wished = 0;
            // DB::table: senza modelli e senza l'ordinamento di default di CardBuilder, a blocchi per non riempire la memoria
            DB::table('cards')->whereNull('original_card_id')->whereIn('type', Card::DECK_TYPES)
                ->select('id', 'type')
                ->chunkById(500, function ($cards) use ($user, $owned, $copies, $leaderBaseCopies, &$wished) {
                    $upsert = [];
                    $delete = [];

                    foreach ($cards as $card) {
                        $target = in_array($card->type, Card::LEADER_BASE_TYPES) ? $leaderBaseCopies : $copies;
                        if ($target === 0) {
                            continue;
                        }

                        $missing = max(0, $target - (int) ($owned[$card->id] ?? 0));
                        if ($missing === 0) {
                            $delete[] = $card->id;
                        } else {
                            $upsert[] = ['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => $missing];
                            $wished++;
                        }
                    }

                    WishlistCard::where('user_id', $user->id)->whereIn('card_id', $delete)->delete();
                    WishlistCard::upsert($upsert, ['user_id', 'card_id'], ['quantity']);
                }, 'id');

            return $wished;
        });
    }

    /**
     * Adds the deck cards created since the given moment to the wishlist of the users who asked for it, with their quantities.
     * A wish that already exists stays as it is, so running it again changes nothing.
     *
     * Aggiunge le carte da mazzo create dal momento indicato ai desideri di chi l'ha chiesto, con le sue quantità.
     * Un desiderio già presente resta com'è, quindi rieseguirlo non cambia nulla.
     */
    public function addNewCards(Carbon $since): void
    {
        $cards = DB::table('cards')->where('created_at', '>=', $since)->whereNull('original_card_id')
            ->whereIn('type', Card::DECK_TYPES)->get(['id', 'type']);
        if ($cards->isEmpty()) {
            return;
        }

        User::where(fn ($q) => $q->where('wish_new_cards', '>', 0)->orWhere('wish_new_leaders_bases', '>', 0))
            ->chunkById(100, function ($users) use ($cards) {
                foreach ($users as $user) {
                    $cards->map(fn ($card) => [
                        'user_id' => $user->id,
                        'card_id' => $card->id,
                        'quantity' => in_array($card->type, Card::LEADER_BASE_TYPES) ? $user->wish_new_leaders_bases : $user->wish_new_cards,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                        ->filter(fn (array $row) => $row['quantity'] > 0)
                        ->chunk(500)
                        ->each(fn ($rows) => DB::table('wishlist_cards')->insertOrIgnore($rows->values()->all()));
                }
            });
    }
}
