<?php

namespace App\Services;

use App\Models\Aspect;
use App\Models\Card;
use App\Models\CardTrait;
use App\Models\Expansion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CardSearch
{
    /**
     * GET parameters accepted by apply(): shared by the /carte page and the deck editor search
     * Parametri GET accettati da apply(): condivisi dalla pagina /carte e dalla ricerca dell'editor mazzi
     */
    public const FILTER_KEYS = [
        'nome', 'testo', 'rarita', 'arene', 'espansioni', 'tipi', 'aspetti', 'tratti',
        'costo_min', 'costo_max', 'vita_min', 'vita_max', 'potenza_min', 'potenza_max',
        'unique_card',
    ];

    /**
     * Card rarities in the order they are shown (same values as the cards.rarity column)
     * Rarità delle carte nell'ordine in cui si mostrano (stessi valori della colonna cards.rarity)
     */
    public const RARITIES = ['Comune', 'Non Comune', 'Rara', 'Leggendaria', 'Speciale'];

    /**
     * Options for the <x-cards-filter> component (expansions, types, aspects, traits, rarities, arenas) plus the min/max bounds
     * Opzioni per il componente <x-cards-filter> (espansioni, tipi, aspetti, tratti, rarità, arene) più i limiti min/max
     */
    public function filterOptions(): array
    {
        return [
            'bounds' => $this->getBounds(),
            'expansions' => Expansion::orderByDesc('legal_date')
                ->where(function ($q) {
                    $q->whereColumn('group_main_expansion', 'expansion')
                        ->orWhereNull('group_main_expansion');
                })
                ->pluck('expansion'),
            'types' => Card::originals()->distinct()->orderBy('type')->pluck('type'),
            'aspects' => Aspect::orderBy('order')->get(['id', 'name']),
            'traits' => CardTrait::orderBy('name')->pluck('name'),
            'rarities' => collect(self::RARITIES),
            'arenas' => Card::originals()->whereNotNull('arena')->distinct()->orderBy('arena')->pluck('arena'),
        ];
    }

    public function getBounds(): array
    {
        return Cache::remember('cards_bounds', 3600, function () {
            $boundsRaw = Card::originals()->toBase()->selectRaw('
                MIN(cost) as cost_min, MAX(cost) as cost_max,
                MIN(health) as health_min, MAX(health) as health_max,
                MIN(power) as power_min, MAX(power) as power_max
            ')->first();

            return [
                'cost' => [(int) ($boundsRaw->cost_min ?? 0), (int) ($boundsRaw->cost_max ?? 0)],
                'health' => [(int) ($boundsRaw->health_min ?? 0), (int) ($boundsRaw->health_max ?? 0)],
                'power' => [(int) ($boundsRaw->power_min ?? 0), (int) ($boundsRaw->power_max ?? 0)],
            ];
        });
    }

    /**
     * Applies GET filters onto a Card query, shared between the /carte page and the public API (Fase 11)
     * Applica i filtri GET su una query di Card, condivisa tra la pagina /carte e l'API pubblica (Fase 11)
     */
    public function apply(Builder $query, array $filters, bool $includeVariants = false, bool $baseCards = false): Builder
    {
        $bounds = $this->getBounds();
        $expansions = array_values(array_filter((array) ($filters['espansioni'] ?? [])));

        return $query
            // con il filtro per espansione la stampa da mostrare la sceglie filterExpansions()
            ->when(! $includeVariants && ! $expansions, fn ($q) => $q->originals())
            ->when($expansions, fn ($q) => $this->filterExpansions($q, $expansions, $includeVariants, $baseCards))
            // il nome cerca anche nel sottotitolo (es. "Luke" trova "Luke Skywalker - Faithful Friend")
            ->when($filters['nome'] ?? null, fn ($q, $nome) => $q->where(
                fn ($q2) => $q2->where('name', 'like', "%{$nome}%")->orWhere('title', 'like', "%{$nome}%")
            ))
            // testo della carta e testo "in gioco" (deploy_text)
            ->when($filters['testo'] ?? null, fn ($q, $testo) => $q->where(
                fn ($q2) => $q2->where('text', 'like', "%{$testo}%")->orWhere('deploy_text', 'like', "%{$testo}%")
            ))
            ->when($filters['rarita'] ?? null, fn ($q, $rarita) => $q->whereIn('rarity', (array) $rarita))
            ->when($filters['arene'] ?? null, fn ($q, $arene) => $q->whereIn('arena', (array) $arene))
            ->when($filters['tipi'] ?? null, fn ($q, $tipi) => $q->whereIn('type', (array) $tipi))
            ->when($filters['aspetti'] ?? null, function ($q, $aspetti) {
                foreach ((array) $aspetti as $aspettoId) {
                    $q->whereHas('aspects', fn ($q2) => $q2->where('aspects.id', $aspettoId));
                }
            })
            ->when($filters['tratti'] ?? null, function ($q, $tratti) {
                foreach ((array) $tratti as $trattoNome) {
                    $q->whereHas('traits', fn ($q2) => $q2->where('traits.name', $trattoNome));
                }
            })
            ->when(
                isset($filters['costo_min']) && $filters['costo_min'] !== '' && (int) $filters['costo_min'] > $bounds['cost'][0],
                fn ($q) => $q->where('cost', '>=', (int) $filters['costo_min'])
            )
            ->when(
                isset($filters['costo_max']) && $filters['costo_max'] !== '' && (int) $filters['costo_max'] < $bounds['cost'][1],
                fn ($q) => $q->where('cost', '<=', (int) $filters['costo_max'])
            )
            ->when(
                isset($filters['vita_min']) && $filters['vita_min'] !== '' && (int) $filters['vita_min'] > $bounds['health'][0],
                fn ($q) => $q->where('health', '>=', (int) $filters['vita_min'])
            )
            ->when(
                isset($filters['vita_max']) && $filters['vita_max'] !== '' && (int) $filters['vita_max'] < $bounds['health'][1],
                fn ($q) => $q->where('health', '<=', (int) $filters['vita_max'])
            )
            ->when(
                isset($filters['potenza_min']) && $filters['potenza_min'] !== '' && (int) $filters['potenza_min'] > $bounds['power'][0],
                fn ($q) => $q->where('power', '>=', (int) $filters['potenza_min'])
            )
            ->when(
                isset($filters['potenza_max']) && $filters['potenza_max'] !== '' && (int) $filters['potenza_max'] < $bounds['power'][1],
                fn ($q) => $q->where('power', '<=', (int) $filters['potenza_max'])
            )
            ->when(
                isset($filters['unique_card']) && $filters['unique_card'] !== '',
                fn ($q) => $q->where('unique_card', (bool) $filters['unique_card'])
            );
    }

    /**
     * Expansion filter: a card must not disappear just because the chosen sets hold one of its versions (e.g. a promo)
     * and not the base card. With $includeVariants every printing of the sets is listed; otherwise one row per card:
     * the base card if it is in the sets, else one of its variants from the sets (or still the base with $baseCards)
     * Filtro per espansione: una carta non deve sparire solo perché nei set scelti c'è una sua versione (es. una promo)
     * e non la carta base. Con $includeVariants si elencano tutte le stampe dei set; altrimenti una riga per carta:
     * la base se è nei set, altrimenti una sua variante presente nei set (o comunque la base con $baseCards)
     */
    private function filterExpansions(Builder $query, array $expansions, bool $includeVariants, bool $baseCards): void
    {
        if ($includeVariants) {
            $query->whereIn('cards.expansion', $expansions);

            return;
        }

        if ($baseCards) {
            $query->originals()->where(fn ($q) => $q
                ->whereIn('cards.expansion', $expansions)
                ->orWhereHas('variants', fn ($q2) => $q2->whereIn('expansion', $expansions)));

            return;
        }

        // una sola variante per carta base, e solo se la base non è già nei set scelti
        $variantIds = DB::table('cards as v')
            ->join('cards as base', 'base.id', '=', 'v.original_card_id')
            ->whereIn('v.expansion', $expansions)
            ->whereNotIn('base.expansion', $expansions)
            ->groupBy('v.original_card_id')
            ->selectRaw('MIN(v.id)');

        $query->where(fn ($q) => $q
            ->where(fn ($q2) => $q2->originals()->whereIn('cards.expansion', $expansions))
            ->orWhereIn('cards.id', $variantIds));
    }
}
