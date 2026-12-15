<?php

namespace App\Services;

/**
 * Draw probabilities for a deck (hypergeometric distribution: drawing without putting cards back).
 * It is a calculation, not a simulation: the numbers are exact and instant. Mulligan is not computed.
 *
 * Probabilità di pescata per un mazzo (distribuzione ipergeometrica: si pesca senza reinserire).
 * È un calcolo, non una simulazione: i numeri sono esatti e istantanei. Il mulligan non è calcolato.
 */
class DrawProbability
{
    /** Cards in the opening hand (rules assumption, changeable from the page) / Carte nella mano iniziale (ipotesi di regolamento, modificabile dalla pagina) */
    public const OPENING_HAND = 6;

    /** Cards drawn at every turn after the first (rules assumption, changeable from the page) / Carte pescate a ogni turno dopo il primo (ipotesi di regolamento, modificabile dalla pagina) */
    public const DRAW_PER_TURN = 2;

    /** Turns shown in the table; turn 1 is the opening hand / Turni mostrati in tabella; il turno 1 è la mano iniziale */
    public const TURNS = [1, 2, 3, 4, 6];

    /**
     * Cards seen by the given turn: the opening hand plus the cards drawn at each later turn, never more than the deck
     * Carte viste al turno indicato: la mano iniziale più le carte pescate a ogni turno successivo, mai più del mazzo
     */
    public function cardsSeen(int $turn, int $hand = self::OPENING_HAND, int $perTurn = self::DRAW_PER_TURN, ?int $deckSize = null): int
    {
        $seen = $hand + $perTurn * max($turn - 1, 0);

        return $deckSize === null ? $seen : min($seen, $deckSize);
    }

    /**
     * Probability of having at least $min copies among the $seen cards drawn from a deck of $deckSize cards with $copies copies
     * Probabilità di avere almeno $min copie tra le $seen carte pescate da un mazzo di $deckSize carte che ne ha $copies
     */
    public function atLeast(int $deckSize, int $copies, int $seen, int $min = 1): float
    {
        if ($min <= 0) {
            return 1.0;
        }

        $seen = min($seen, $deckSize);
        if ($copies < $min || $seen < $min) {
            return 0.0;
        }

        $miss = 0.0;
        for ($k = 0; $k < $min; $k++) {
            $miss += $this->exactly($deckSize, $copies, $seen, $k);
        }

        return max(0.0, min(1.0, 1 - $miss));
    }

    /**
     * Expected number of copies among the cards seen
     * Numero atteso di copie tra le carte viste
     */
    public function expected(int $deckSize, int $copies, int $seen): float
    {
        if ($deckSize <= 0) {
            return 0.0;
        }

        return min($seen, $deckSize) * $copies / $deckSize;
    }

    /**
     * Probability of drawing exactly $k copies: C(K,k)·C(N−K,seen−k) / C(N,seen)
     * Probabilità di pescare esattamente $k copie: C(K,k)·C(N−K,seen−k) / C(N,seen)
     */
    private function exactly(int $deckSize, int $copies, int $seen, int $k): float
    {
        $others = $seen - $k;
        if ($k > $copies || $others < 0 || $others > $deckSize - $copies) {
            return 0.0;
        }

        return $this->binomial($copies, $k) * $this->binomial($deckSize - $copies, $others) / $this->binomial($deckSize, $seen);
    }

    /**
     * Binomial coefficient as a float, computed as a running product (no libraries needed for deck sizes)
     * Coefficiente binomiale in float, calcolato a prodotto (per le dimensioni dei mazzi non servono librerie)
     */
    private function binomial(int $n, int $k): float
    {
        if ($k < 0 || $k > $n) {
            return 0.0;
        }

        $k = min($k, $n - $k);
        $result = 1.0;
        for ($i = 1; $i <= $k; $i++) {
            $result = $result * ($n - $k + $i) / $i;
        }

        return $result;
    }
}
