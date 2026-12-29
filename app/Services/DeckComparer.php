<?php

namespace App\Services;

use App\Enums\CardOrder;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Support\Collection;

/**
 * Compares two decks side by side: two different decks or two versions of the same one (a version is a deck row).
 * Leader and base are shown apart and never counted in the card lists, sizes, similarity or curves.
 *
 * Confronta due mazzi affiancati: due mazzi diversi o due versioni dello stesso (una versione è una riga di mazzo).
 * Leader e base si mostrano a parte e non entrano mai nelle liste di carte, nelle dimensioni, nella somiglianza e nelle curve.
 */
class DeckComparer
{
    /**
     * @return array{
     *     sideboard: list<array{card: Card, a: int, b: int}>,
     *     common: list<array{card: Card, a: int, b: int}>,
     *     onlyA: list<array{card: Card, quantity: int}>,
     *     onlyB: list<array{card: Card, quantity: int}>,
     *     changed: list<array{card: Card, a: int, b: int}>,
     *     sizeA: int, sizeB: int, sharedCopies: int, similarity: float,
     *     leadersA: Collection, leadersB: Collection, baseA: ?Card, baseB: ?Card,
     *     curveA: array<int,int>, curveB: array<int,int>
     * }
     */
    public function compare(Deck $a, Deck $b, CardOrder $order = CardOrder::Rotation): array
    {
        $a->loadMissing('cards');
        $b->loadMissing('cards');

        $quantitiesA = $this->quantities($a);
        $quantitiesB = $this->quantities($b);

        // un'unica query: arriva già nell'ordinamento di default di CardBuilder (aspetti, tipo, costo, nome...)
        $cards = $order->sort(Card::with('expansionModel')->whereIn('id', array_unique(array_merge(array_keys($quantitiesA), array_keys($quantitiesB))))->get())
            ->keyBy('id');

        $common = $onlyA = $onlyB = $changed = [];
        $sharedCopies = 0;
        foreach ($cards as $id => $card) {
            $qa = $quantitiesA[$id] ?? 0;
            $qb = $quantitiesB[$id] ?? 0;

            if ($qa > 0 && $qb > 0) {
                $common[] = ['card' => $card, 'a' => $qa, 'b' => $qb];
                $sharedCopies += min($qa, $qb);
                if ($qa !== $qb) {
                    $changed[] = ['card' => $card, 'a' => $qa, 'b' => $qb];
                }
            } elseif ($qa > 0) {
                $onlyA[] = ['card' => $card, 'quantity' => $qa];
            } elseif ($qb > 0) {
                $onlyB[] = ['card' => $card, 'quantity' => $qb];
            }
        }

        $sizeA = array_sum($quantitiesA);
        $sizeB = array_sum($quantitiesB);
        $biggest = max($sizeA, $sizeB);

        $maxCost = (int) $cards->max(fn (Card $card) => (int) $card->cost);

        // sideboard a parte: non entra in somiglianza, dimensioni e curve
        $a->loadMissing('sideboard');
        $b->loadMissing('sideboard');
        $sideA = $a->sideboard->keyBy('id');
        $sideB = $b->sideboard->keyBy('id');
        // riletta con Card::get() per avere l'unione delle due sideboard nell'ordine scelto
        $sideboard = $order->sort(Card::with('expansionModel')->whereIn('id', $sideA->keys()->merge($sideB->keys())->unique()->values())->get())->map(fn (Card $card) => [
            'card' => $card,
            'a' => (int) ($sideA->get($card->id)?->pivot->quantity ?? 0),
            'b' => (int) ($sideB->get($card->id)?->pivot->quantity ?? 0),
        ])->values()->all();

        return [
            'sideboard' => $sideboard,
            'common' => $common,
            'onlyA' => $onlyA,
            'onlyB' => $onlyB,
            'changed' => $changed,
            'sizeA' => $sizeA,
            'sizeB' => $sizeB,
            'sharedCopies' => $sharedCopies,
            // due mazzi senza carte sono uguali: 100
            'similarity' => $biggest === 0 ? 100.0 : $sharedCopies / $biggest * 100.0,
            'leadersA' => $order->sort($a->cards->loadMissing('expansionModel')->where('type', 'Leader')),
            'leadersB' => $order->sort($b->cards->loadMissing('expansionModel')->where('type', 'Leader')),
            'baseA' => $a->cards->firstWhere('type', 'Base'),
            'baseB' => $b->cards->firstWhere('type', 'Base'),
            'curveA' => $this->curve($cards, $quantitiesA, $maxCost),
            'curveB' => $this->curve($cards, $quantitiesB, $maxCost),
        ];
    }

    /**
     * Copies of each card of the deck by card id, leader and base left out
     * Copie di ogni carta del mazzo per id della carta, leader e base esclusi
     *
     * @return array<string|int, int>
     */
    private function quantities(Deck $deck): array
    {
        return $deck->cards
            ->reject(fn (Card $card) => in_array($card->type, ['Leader', 'Base']))
            ->mapWithKeys(fn (Card $card) => [$card->id => (int) $card->pivot->quantity])
            ->filter(fn (int $quantity) => $quantity > 0)
            ->all();
    }

    /**
     * Cards per cost from 0 to the highest cost of the two decks, with no gaps
     * Carte per costo da 0 al costo più alto dei due mazzi, senza buchi
     *
     * @return array<int, int>
     */
    private function curve(Collection $cards, array $quantities, int $maxCost): array
    {
        $curve = array_fill(0, $maxCost + 1, 0);
        foreach ($quantities as $id => $quantity) {
            $curve[(int) $cards[$id]->cost] += $quantity;
        }

        return $curve;
    }
}
