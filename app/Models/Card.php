<?php

namespace App\Models;

use App\Models\Builders\CardBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    /**
     * Card types that can be part of a deck (tokens are excluded)
     * Tipi di carta che possono stare in un mazzo (i segnalini sono esclusi)
     */
    public const DECK_TYPES = ['Base', 'Evento', 'Leader', 'Miglioria', 'Unità'];

    /**
     * Types a deck uses a single copy of: they have their own quantity in the wishlist settings
     * Tipi di cui un mazzo usa una sola carta: nelle impostazioni dei desideri hanno una quantità a parte
     */
    public const LEADER_BASE_TYPES = ['Leader', 'Base'];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cards';

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (Card $card) {
            $card->id = "{$card->expansion}{$card->number}";
            if ($card->isVariant()) {
                $card->id = "{$card->id}-{$card->cid}";
            }
        });
    }

    protected $fillable = [
        'expansion',
        'number',
        'cid',
        'swu_id',
        'swu_hash',
        'original_card_id',
        'variant_type',
        'variant_code',
        'unique_card',
        'name',
        'title',
        'type',
        'rarity',
        'cost',
        'health',
        'power',
        'text',
        'deploy_text',
        'arena',
        'artist',
        'front_art_path',
        'back_art_path',
        'max_copies',
        'release_date',
    ];

    protected $casts = [
        'release_date' => 'date',
        'unique_card' => 'boolean',
    ];

    protected $appends = [
        'snippet',
    ];

    /**
     * Get the card's snippet attribute for display purposes
     * Ottiene il testo di anteprima della carta per la visualizzazione
     *
     * @return string The formatted snippet with ID, name and title (if present)
     */
    public function getSnippetAttribute()
    {
        $snippet = "$this->expansion-$this->number - ⟡$this->name";
        if (isset($this->title) && strlen($this->title) > 0) {
            return $snippet.', '.strtoupper($this->title);
        }

        return str_replace('⟡', '', $snippet);
    }

    public function expansionModel()
    {
        return $this->belongsTo(Expansion::class, 'expansion', 'expansion');
    }

    public function aspects()
    {
        return $this->belongsToMany(Aspect::class, 'card_aspect', 'card_id', 'aspect_id')
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function traits()
    {
        return $this->belongsToMany(CardTrait::class, 'card_trait', 'card_id', 'trait_name');
    }

    public function decks()
    {
        return $this->belongsToMany(Deck::class, 'deck_cards', 'card_id', 'deck_id')
            ->using(DeckCard::class)
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /**
     * Secondary aspect of the card (Heroism or Villainy), null if it has none
     * Aspetto secondario della carta (Eroismo o Malvagità), null se non ne ha
     */
    public function secondaryAspect(): ?Aspect
    {
        return $this->aspects->first(
            fn (Aspect $aspect) => in_array($aspect->name, ['Eroismo', 'Malvagità'])
        );
    }

    public function newEloquentBuilder($query): CardBuilder
    {
        return new CardBuilder($query);
    }

    public function getAspectOrderKeyAttribute(): string
    {
        return $this->aspects
            ->sortBy(fn ($a) => $a->pivot->position ?? 0)
            ->map(fn ($a) => str_pad((string) $a->order, 4, '0', STR_PAD_LEFT))
            ->join('');
    }

    public function collectionCards()
    {
        return $this->hasMany(CollectionCard::class, 'card_id');
    }

    /**
     * Original card this card is a variant of (null when this card is the original)
     * Carta originale di cui questa è una variante (null se è lei l'originale)
     */
    public function originalCard()
    {
        return $this->belongsTo(Card::class, 'original_card_id');
    }

    /**
     * Alternative versions (Hyperspace, Showcase, Promos...) of this card
     * Versioni alternative (Hyperspace, Showcase, Promo...) di questa carta
     */
    public function variants()
    {
        return $this->hasMany(Card::class, 'original_card_id');
    }

    /**
     * Only original cards: the ones that appear in lists, decks and standard views
     * Solo le carte originali: quelle che compaiono in liste, mazzi e catalogo
     */
    public function scopeOriginals(Builder $query): Builder
    {
        return $query->whereNull('cards.original_card_id');
    }

    public function isVariant(): bool
    {
        return $this->original_card_id !== null;
    }

    /** Prezzo Cardmarket di questa stampa / Cardmarket price of this printing */
    public function price()
    {
        return $this->hasOne(CardPrice::class, 'card_id')->where('source', CardPrice::SOURCE);
    }
}
