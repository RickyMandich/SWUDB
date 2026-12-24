<?php

namespace App\Services\DeckValidation;

use App\Models\Deck;
use Illuminate\Support\Collection;

trait ValidatesSideboard
{
    private const MAX_SIDEBOARD = 10;

    /**
     * Sideboard rules of the two-player formats: size, no leaders or bases, copy limit counted on deck + sideboard
     * Regole della sideboard nei formati a due giocatori: dimensione, niente leader o basi, limite di copie su mazzo + sideboard
     *
     * @param  Collection|null  $validExpansions  espansioni ammesse, `null` se il formato non ha rotazione
     * @return array<int, string>
     */
    private function sideboardErrors(Deck $deck, ?Collection $validExpansions = null): array
    {
        $errors = [];
        $size = $deck->sideboard->sum('pivot.quantity');

        if ($size > self::MAX_SIDEBOARD) {
            $errors[] = 'La sideboard può avere al massimo '.self::MAX_SIDEBOARD." carte (ora {$size}).";
        }

        $main = $deck->cards->keyBy('id');

        foreach ($deck->sideboard as $card) {
            if (in_array($card->type, ['Leader', 'Base'])) {
                $errors[] = "{$card->snippet}: leader e basi non possono stare nella sideboard.";

                continue;
            }

            $limit = $card->max_copies ?? 3;
            $copies = $card->pivot->quantity + ($main->get($card->id)?->pivot->quantity ?? 0);
            if ($copies > $limit) {
                $errors[] = "Troppe copie di {$card->snippet} tra mazzo e sideboard ({$copies}/{$limit}).";
            }

            // se la carta è anche nel mazzo, la rotazione è già segnalata lì
            if ($validExpansions !== null && ! $main->has($card->id) && ! $validExpansions->contains($card->expansion)) {
                $errors[] = "{$card->snippet} è fuori rotazione per il formato Premier.";
            }
        }

        return $errors;
    }
}
