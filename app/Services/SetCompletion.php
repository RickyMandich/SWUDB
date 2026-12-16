<?php

namespace App\Services;

use App\Models\Expansion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How many cards of each set a user owns out of how many exist.
 * Only original cards count: owning any version of a card (normal, Hyperspace, Showcase...) counts as owning it,
 * and two versions of the same card count once. Sets are the main expansions, so promo cards do not inflate the totals.
 *
 * Quante carte di ogni set possiede un utente su quante esistono.
 * Si contano solo le carte originali: averne una qualunque versione (normale, Hyperspace, Showcase...) vale come averla,
 * e due versioni della stessa carta contano una volta. I set sono le espansioni principali, quindi le promo non gonfiano i totali.
 */
class SetCompletion
{
    /**
     * One row per set, newest first (by legal date); sets without cards are left out
     * Una riga per set, dal più recente (per data legale); i set senza carte non compaiono
     *
     * @return Collection<int, array{set: string, total: int, owned: int, missing: int, percent: float}>
     */
    public function forUser(User $user): Collection
    {
        // set = espansioni principali: senza gruppo o con gruppo uguale al proprio codice (i sottoinsiemi, come i token, no)
        $sets = Expansion::query()
            ->where(fn ($q) => $q->whereColumn('group_main_expansion', 'expansion')->orWhereNull('group_main_expansion'))
            ->orderByDesc('legal_date')
            ->orderBy('expansion')
            ->pluck('expansion');

        // 1. originali di ogni set
        $totals = DB::table('cards')
            ->whereNull('original_card_id')
            ->whereIn('expansion', $sets)
            ->selectRaw('expansion, COUNT(*) as total')
            ->groupBy('expansion')
            ->pluck('total', 'expansion');

        // 2. originali posseduti: la collezione dell'utente riportata alla carta originale (COALESCE), contata una volta sola per carta
        $ownedBaseIds = DB::table('collection_cards')
            ->join('cards', 'cards.id', '=', 'collection_cards.card_id')
            ->where('collection_cards.user_id', $user->id)
            ->where('collection_cards.quantity', '>', 0)
            ->selectRaw('COALESCE(cards.original_card_id, cards.id)')
            ->distinct();

        $owned = DB::table('cards')
            ->whereNull('original_card_id')
            ->whereIn('expansion', $sets)
            ->whereIn('id', $ownedBaseIds)
            ->selectRaw('expansion, COUNT(*) as owned')
            ->groupBy('expansion')
            ->pluck('owned', 'expansion');

        return $sets
            ->filter(fn (string $set) => (int) ($totals[$set] ?? 0) > 0)
            ->map(function (string $set) use ($totals, $owned) {
                $total = (int) $totals[$set];
                $have = (int) ($owned[$set] ?? 0);

                return [
                    'set' => $set,
                    'total' => $total,
                    'owned' => $have,
                    'missing' => $total - $have,
                    'percent' => $have / $total * 100.0,
                ];
            })
            ->values();
    }
}
