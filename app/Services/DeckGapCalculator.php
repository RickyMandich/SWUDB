<?php

namespace App\Services;

use App\Models\CardLoan;
use App\Models\CollectionCard;
use App\Models\Deck;
use App\Models\ProxyCard;
use App\Models\User;

class DeckGapCalculator
{
    /**
     * Copies needed / present / covered by loans / held by other decks / missing / replaceable with a proxy, per ORIGINAL card: the copies of every variant owned by the user count as copies of the original.
     * Copie richieste / presenti / coperte da prestiti / impegnate in altri mazzi / mancanti / sostituibili con una proxy, per carta ORIGINALE: le copie di ogni variante possedute dall'utente contano come copie dell'originale.
     *
     * Sources of copies, in consumption order, for EVERY deck: real copies (collection), loans, proxies. Real copies and proxies are shared by all the decks of the user; a loan is recorded for ONE deck and covers only that deck.
     * Fonti di copie, in ordine di consumo, per OGNI mazzo: copie vere (collezione), prestiti, proxy. Copie vere e proxy sono condivise da tutti i mazzi dell'utente; un prestito è segnato per UN mazzo e copre solo quello.
     *
     * The other assembled decks of the user are served first, in id order (each one takes real copies, then its own loans, then proxies); this deck is served with what is left. A proxy never covers a card: what this deck lacks after real copies and loans is "held elsewhere" for as many copies as the other decks took from the real copies, "missing" for the rest.
     * Gli altri mazzi assemblati dell'utente si servono prima, in ordine di id (ognuno prende copie vere, poi i suoi prestiti, poi proxy); questo mazzo si serve con quello che resta. Una proxy non copre mai una carta: quello che a questo mazzo manca dopo copie vere e prestiti è "impegnato altrove" per tante copie quante gli altri mazzi ne hanno prese tra quelle vere, "mancante" per il resto.
     *
     * `present` counts real copies only, `loaned` the copies covered by loans, `needed` the copies the deck asks for. `proxy` counts the copies among `missing` + `reservedElsewhere` for which a free proxy exists: it is a subset of them, not an extra share. `otherDecks` lists, for every card of this deck, the other assembled decks that also contain it.
     * `present` conta solo le copie vere, `loaned` le copie coperte da prestiti, `needed` le copie che il mazzo richiede. `proxy` conta, tra le copie `missing` + `reservedElsewhere`, quelle per cui c'è una proxy libera: è un loro sottoinsieme, non una quota in più. `otherDecks` elenca, per ogni carta di questo mazzo, gli altri mazzi assemblati che la contengono.
     *
     * @return array{needed: array<string,int>, missing: array<string,int>, reservedElsewhere: array<string,int>, present: array<string,int>, proxy: array<string,int>, loaned: array<string,int>, otherDecks: array<string, list<array{deck: string, version: int, quantity: int}>>}
     */
    public function forDeck(Deck $deck, User $user): array
    {
        $required = $this->requiredCopies($deck);

        // Copie possedute per carta originale: la riga dell'originale più quelle di tutte le sue varianti
        $realPool = CollectionCard::where('collection_cards.user_id', $user->id)
            ->join('cards', 'cards.id', '=', 'collection_cards.card_id')
            ->selectRaw('COALESCE(cards.original_card_id, cards.id) as base_id, SUM(collection_cards.quantity) as qty')
            ->groupByRaw('COALESCE(cards.original_card_id, cards.id)')
            ->pluck('qty', 'base_id')
            ->map(fn ($qty) => (int) $qty)
            ->all();

        // Proxy dell'utente, sempre per carta originale
        $proxyPool = ProxyCard::where('user_id', $user->id)->pluck('quantity', 'card_id')
            ->map(fn ($qty) => (int) $qty)
            ->all();

        // Prestiti dell'utente per mazzo e carta originale (i prestiti di più persone si sommano): chiave "{mazzo}|{carta}"
        $loans = CardLoan::where('user_id', $user->id)->whereNotNull('deck_id')
            ->selectRaw('deck_id, card_id, SUM(quantity) as qty')->groupBy('deck_id', 'card_id')->get()
            ->mapWithKeys(fn ($row) => ["{$row->deck_id}|{$row->card_id}" => (int) $row->qty])
            ->all();

        // Gli altri mazzi assemblati dell'utente (escluso quello che si sta guardando) prendono per primi dai serbatoi condivisi
        $takenByOthers = [];
        $otherDecks = [];
        $others = Deck::with('cards', 'sideboard')->where('user_id', $user->id)->where('assembled', true)
            ->where('id', '!=', $deck->id)
            // le altre versioni dello stesso mazzo sono lo stesso mazzo fisico, non "un altro mazzo"
            ->when($deck->user_id === $user->id, fn ($q) => $q->where('name', '!=', $deck->name))
            ->orderBy('id')->get();

        foreach ($others as $other) {
            foreach ($this->requiredCopies($other) as $cardId => $needed) {
                [$usedReal, , $usedProxy] = $this->consume($needed, $realPool[$cardId] ?? 0, $loans["{$other->id}|{$cardId}"] ?? 0, $proxyPool[$cardId] ?? 0);

                $realPool[$cardId] = ($realPool[$cardId] ?? 0) - $usedReal;
                $proxyPool[$cardId] = ($proxyPool[$cardId] ?? 0) - $usedProxy;
                $takenByOthers[$cardId] = ($takenByOthers[$cardId] ?? 0) + $usedReal; // le proxy non rendono una carta "impegnata altrove"

                if ($required->has($cardId)) {
                    $otherDecks[$cardId][] = ['deck' => $other->name, 'version' => (int) $other->version, 'quantity' => $needed];
                }
            }
        }

        $missing = [];
        $reservedElsewhere = [];
        $present = [];
        $proxy = [];
        $loaned = [];

        foreach ($required as $cardId => $needed) {
            [$usedReal, $usedLoan, $usedProxy] = $this->consume($needed, $realPool[$cardId] ?? 0, $loans["{$deck->id}|{$cardId}"] ?? 0, $proxyPool[$cardId] ?? 0);

            if ($usedReal > 0) {
                $present[$cardId] = $usedReal;
            }
            if ($usedLoan > 0) {
                $loaned[$cardId] = $usedLoan;
            }
            if ($usedProxy > 0) {
                $proxy[$cardId] = $usedProxy;
            }

            $shortfall = $needed - $usedReal - $usedLoan; // le proxy non coprono: la carta resta mancante
            if ($shortfall <= 0) {
                continue;
            }

            $held = min($shortfall, $takenByOthers[$cardId] ?? 0);

            if ($held > 0) {
                $reservedElsewhere[$cardId] = $held;
            }
            if (($trulyMissing = $shortfall - $held) > 0) {
                $missing[$cardId] = $trulyMissing;
            }
        }

        return [
            'needed' => $required->all(),
            'missing' => $missing,
            'reservedElsewhere' => $reservedElsewhere,
            'present' => $present,
            'proxy' => $proxy,
            'loaned' => $loaned,
            'otherDecks' => $otherDecks,
        ];
    }

    /**
     * Copies a deck asks for (main deck + sideboard), per ORIGINAL card (the deck has only originals; an old deck holding a variant id is brought back to its original)
     * Copie che un mazzo richiede (mazzo + sideboard), per carta ORIGINALE (il mazzo ha solo originali; un mazzo vecchio con l'id di una variante si riconduce comunque all'originale)
     *
     * @return \Illuminate\Support\Collection<string, int>
     */
    protected function requiredCopies(Deck $deck)
    {
        return $deck->cards->toBase()->concat($deck->sideboard)
            ->groupBy(fn ($card) => $card->original_card_id ?? $card->id)
            ->map(fn ($cards) => $cards->sum(fn ($card) => (int) $card->pivot->quantity));
    }

    /**
     * Splits `$needed` copies between real copies, loans and proxies, in this order
     * Divide `$needed` copie tra copie vere, prestiti e proxy, in quest'ordine
     *
     * @return array{0: int, 1: int, 2: int} [real, loan, proxy]
     */
    protected function consume(int $needed, int $real, int $loan, int $proxy): array
    {
        $usedReal = min($needed, max(0, $real));
        $usedLoan = min($needed - $usedReal, max(0, $loan));
        $usedProxy = min($needed - $usedReal - $usedLoan, max(0, $proxy));

        return [$usedReal, $usedLoan, $usedProxy];
    }
}
