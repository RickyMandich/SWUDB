<?php

namespace App\Enums;

use App\Models\Deck;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The two ways players keep their collection, used by deck, missing cards and wishlist lists
 * I due modi in cui i giocatori tengono la collezione, usati dalle liste di mazzo, mancanti e desideri
 */
enum CardOrder: string
{
    case Rotation = 'rotazione';
    case Expansion = 'espansione';

    public const PARAMETER = 'ordine';

    public function label(): string
    {
        return match ($this) {
            self::Rotation => 'Per rotazione',
            self::Expansion => 'Per espansione',
        };
    }

    /**
     * Order asked by `?ordine=`, remembered in the session when there is one; rotation by default
     * Ordine chiesto con `?ordine=`, ricordato in sessione quando c'è; di default per rotazione
     */
    public static function fromRequest(Request $request): self
    {
        $asked = self::tryFrom((string) $request->query(self::PARAMETER));
        if (! $request->hasSession()) {
            return $asked ?? self::Rotation;
        }
        if ($asked !== null) {
            $request->session()->put(self::PARAMETER, $asked->value);
        }

        return $asked ?? self::tryFrom((string) $request->session()->get(self::PARAMETER)) ?? self::Rotation;
    }

    /**
     * Sorts cards already in the default card order (the sort is stable, so that order survives inside each rotation)
     * Ordina carte già nell'ordine di default (l'ordinamento è stabile, quindi dentro ogni rotazione quell'ordine resta)
     */
    public function sort(Collection $cards): Collection
    {
        $keys = match ($this) {
            self::Rotation => [fn ($a, $b) => (string) $a->expansionModel?->rotation <=> (string) $b->expansionModel?->rotation],
            self::Expansion => [
                fn ($a, $b) => $a->expansionModel?->legal_date <=> $b->expansionModel?->legal_date,
                fn ($a, $b) => $a->expansion <=> $b->expansion,
                fn ($a, $b) => (int) $a->number <=> (int) $b->number,
            ],
        };

        return $cards->sortBy($keys)->values();
    }

    /**
     * Puts the card relations of a deck in this order
     * Mette in quest'ordine le relazioni con le carte di un mazzo
     */
    public function applyToDeck(Deck $deck): Deck
    {
        foreach (['cards', 'sideboard', 'leaders'] as $relation) {
            $deck->loadMissing("{$relation}.expansionModel");
            $deck->setRelation($relation, $this->sort($deck->getRelation($relation)));
        }

        return $deck;
    }
}
