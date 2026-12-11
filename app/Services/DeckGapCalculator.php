<?php

namespace App\Services;

use App\Models\CardLoan;
use App\Models\CollectionCard;
use App\Models\Deck;
use App\Models\DeckCard;
use App\Models\ProxyCard;
use App\Models\User;

class DeckGapCalculator
{
    /**
     * Copies missing / reserved elsewhere / present / covered by proxies / covered by loans, per ORIGINAL card: the copies of every variant owned by the user count as copies of the original.
     * Copie mancanti / impegnate altrove / presenti / coperte da proxy / coperte da prestiti, per carta ORIGINALE: le copie di ogni variante possedute dall'utente contano come copie dell'originale.
     *
     * Sources of copies, in consumption order: real copies (collection), proxies, loans. The copies reserved by the user's other assembled decks are subtracted in that same order, and what is left covers this deck in that same order.
     * Fonti di copie, in ordine di consumo: copie vere (collezione), proxy, prestiti. Le copie impegnate dagli altri mazzi assemblati dell'utente si sottraggono in quell'ordine, e quello che resta copre questo mazzo nello stesso ordine.
     *
     * `present` counts real copies only, `proxy` the copies covered by proxies, `loaned` the ones covered by loans.
     * `present` conta solo le copie vere, `proxy` le copie coperte da proxy, `loaned` quelle coperte da prestiti.
     *
     * @return array{missing: array<string,int>, reservedElsewhere: array<string,int>, present: array<string,int>, proxy: array<string,int>, loaned: array<string,int>}
     */
    public function forDeck(Deck $deck, User $user): array
    {
        // Il mazzo ha solo originali; un mazzo vecchio con l'id di una variante si riconduce comunque all'originale
        $required = $deck->cards
            ->groupBy(fn ($card) => $card->original_card_id ?? $card->id)
            ->map(fn ($cards) => $cards->sum(fn ($card) => (int) $card->pivot->quantity));

        // Copie possedute per carta originale: la riga dell'originale più quelle di tutte le sue varianti
        $owned = CollectionCard::where('collection_cards.user_id', $user->id)
            ->join('cards', 'cards.id', '=', 'collection_cards.card_id')
            ->selectRaw('COALESCE(cards.original_card_id, cards.id) as base_id, SUM(collection_cards.quantity) as qty')
            ->groupByRaw('COALESCE(cards.original_card_id, cards.id)')
            ->pluck('qty', 'base_id');

        // Proxy e prestiti dell'utente, sempre per carta originale (i prestiti di più persone si sommano)
        $proxies = ProxyCard::where('user_id', $user->id)->pluck('quantity', 'card_id');
        $loans = CardLoan::where('user_id', $user->id)
            ->selectRaw('card_id, SUM(quantity) as qty')->groupBy('card_id')->pluck('qty', 'card_id');

        // copie già impegnate nei mazzi assemblati dell'utente, escluso il mazzo che si sta guardando
        $reserved = DeckCard::whereHas('deck', fn ($q) => $q->where('user_id', $user->id)
            ->where('assembled', true)->where('id', '!=', $deck->id))
            ->selectRaw('card_id, SUM(quantity) as qty')->groupBy('card_id')->pluck('qty', 'card_id');

        $missing = [];
        $reservedElsewhere = [];
        $present = [];
        $proxy = [];
        $loaned = [];

        foreach ($required as $cardId => $needed) {
            $realQty = (int) ($owned[$cardId] ?? 0);
            $proxyQty = (int) ($proxies[$cardId] ?? 0);
            $loanQty = (int) ($loans[$cardId] ?? 0);
            $reservedQty = (int) ($reserved[$cardId] ?? 0);

            // le copie impegnate altrove consumano prima le vere, poi le proxy, poi i prestiti
            $toTake = $reservedQty;
            $realFree = max(0, $realQty - $toTake);
            $toTake = max(0, $toTake - $realQty);
            $proxyFree = max(0, $proxyQty - $toTake);
            $toTake = max(0, $toTake - $proxyQty);
            $loanFree = max(0, $loanQty - $toTake);

            // quello che resta copre il mazzo, nello stesso ordine
            $usedReal = min($needed, $realFree);
            $usedProxy = min($needed - $usedReal, $proxyFree);
            $usedLoan = min($needed - $usedReal - $usedProxy, $loanFree);

            if ($usedReal > 0) {
                $present[$cardId] = $usedReal;
            }
            if ($usedProxy > 0) {
                $proxy[$cardId] = $usedProxy;
            }
            if ($usedLoan > 0) {
                $loaned[$cardId] = $usedLoan;
            }

            $shortfall = $needed - $usedReal - $usedProxy - $usedLoan;
            if ($shortfall <= 0) {
                continue;
            }

            $reservedContribution = min($shortfall, $reservedQty);

            if ($reservedContribution > 0) {
                $reservedElsewhere[$cardId] = $reservedContribution;
            }
            if (($trulyMissing = $shortfall - $reservedContribution) > 0) {
                $missing[$cardId] = $trulyMissing;
            }
        }

        return compact('missing', 'reservedElsewhere', 'present', 'proxy', 'loaned');
    }
}
