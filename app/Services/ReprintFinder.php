<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Expansion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds the cards printed in more than one set, grouped by base set.
 * The import does not link a reprint to the first printing (both are saved as original cards), so two originals are
 * the same card when name, subtitle, type, cost, power and health match; variants follow their original card.
 * A set is the main expansion: subsets (tokens, grouped promos) count as their main one.
 *
 * Trova le carte stampate in più di un set, raggruppate per set base.
 * L'import non collega una ristampa alla prima stampa (sono entrambe carte originali), quindi due originali sono la
 * stessa carta quando coincidono nome, sottotitolo, tipo, costo, potenza e vita; le varianti seguono il loro originale.
 * Il set è l'espansione principale: i sottoinsiemi (segnalini, promo raggruppate) contano come quella principale.
 */
class ReprintFinder
{
    private const COLUMNS = ['id', 'original_card_id', 'expansion', 'number', 'name', 'title', 'type', 'cost', 'power', 'health', 'front_art_path'];

    /**
     * One entry per base set (newest first) that shares at least a card with another set.
     * Base sets are the sets holding original cards. With $baseSetsOnly the other sets must be base sets too (no promos).
     * Una voce per set base (dal più recente) che ha almeno una carta in comune con un altro set.
     * I set base sono quelli con carte originali. Con $baseSetsOnly anche gli altri set devono essere base (niente promo).
     *
     * @return Collection<string, Collection<int, array{card: object, others: array<string, object>}>>
     */
    public function bySet(bool $baseSetsOnly = false): Collection
    {
        $expansions = Expansion::query()->orderByDesc('legal_date')->orderBy('expansion')
            ->get(['expansion', 'group_main_expansion']);
        $mainOf = $expansions->mapWithKeys(fn (Expansion $e) => [$e->expansion => $e->group_main_expansion ?: $e->expansion]);

        // segnalini esclusi: si ripetono in quasi tutti i set
        $originals = DB::table('cards')->whereNull('original_card_id')->whereIn('type', Card::DECK_TYPES)
            ->orderBy('expansion')->orderBy('number')->get(self::COLUMNS);

        $baseSets = $originals->map(fn (object $card) => $mainOf[$card->expansion])->flip();

        // chiave della carta => set => stampa da mostrare (prima gli originali, poi le varianti)
        $printings = [];
        $keyOf = [];
        foreach ($originals as $card) {
            $keyOf[$card->id] = $key = $this->identity($card);
            $printings[$key][$mainOf[$card->expansion]] ??= $card;
        }

        $variants = DB::table('cards')->whereNotNull('original_card_id')->orderBy('number')->orderBy('id')->get(self::COLUMNS);
        foreach ($variants as $variant) {
            $key = $keyOf[$variant->original_card_id] ?? null;
            if ($key !== null) {
                $printings[$key][$mainOf[$variant->expansion]] ??= $variant;
            }
        }

        // ordine dei set: dal più recente, per data legale
        $order = $mainOf->values()->unique()->values()->flip();
        $sections = [];

        foreach ($printings as $sets) {
            if ($baseSetsOnly) {
                $sets = array_intersect_key($sets, $baseSets->all());
            }
            if (count($sets) < 2) {
                continue;
            }
            uksort($sets, fn ($a, $b) => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));

            foreach ($sets as $set => $card) {
                if ($baseSets->has($set)) {
                    $sections[$set][] = ['card' => $card, 'others' => array_diff_key($sets, [$set => true])];
                }
            }
        }

        return collect($sections)
            ->sortKeysUsing(fn ($a, $b) => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX))
            ->map(fn (array $entries) => collect($entries)->sortBy('card.number')->values());
    }

    private function identity(object $card): string
    {
        return implode('|', array_map(
            fn ($value) => mb_strtolower(trim((string) $value)),
            [$card->name, $card->title, $card->type, $card->cost, $card->power, $card->health],
        ));
    }
}
