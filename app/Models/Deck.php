<?php

namespace App\Models;

use App\Enums\DeckFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Deck extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'format',
        'is_public',
        'assembled',
        'version',
        'previous_version_id',
    ];

    protected $casts = [
        'format' => DeckFormat::class,
        'is_public' => 'boolean',
        'assembled' => 'boolean',
    ];

    /**
     * Validation rules for a deck name: unique among the owner's decks and safe inside a URL
     * Regole per il nome di un mazzo: unico tra i mazzi del proprietario e utilizzabile in un indirizzo
     *
     * @param  string|null  $current  present name of the deck being renamed (its versions are not duplicates)
     */
    public static function nameRules(int $userId, ?string $current = null): array
    {
        $unique = Rule::unique('decks')->where(fn ($q) => $q->where('user_id', $userId)
            ->when($current !== null, fn ($q) => $q->where('name', '!=', $current)));

        return ['required', 'string', 'max:255', 'not_regex:~[/\\\\?#]~', $unique];
    }

    /**
     * All the versions of this deck (same owner and same name), itself included
     * Tutte le versioni di questo mazzo (stesso proprietario e stesso nome), lui compreso
     */
    public function versionChain(): Builder
    {
        return static::query()->where('user_id', $this->user_id)->where('name', $this->name);
    }

    /**
     * Only the newest version of each deck (the ones without a next version)
     * Solo l'ultima versione di ogni mazzo (quelle senza una versione successiva)
     */
    public function scopeLatestVersions(Builder $query): void
    {
        $query->whereDoesntHave('nextVersion');
    }

    /**
     * Decks the given person can see: the public ones, plus their own if logged in
     * Mazzi che la persona può vedere: quelli pubblici, più i propri se è loggata
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        $query->where(function (Builder $q) use ($user) {
            $q->where('is_public', true)
                ->when($user, fn (Builder $q2, User $u) => $q2->orWhere('user_id', $u->id));
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'deck_tag');
    }

    public function cards()
    {
        return $this->belongsToMany(Card::class, 'deck_cards', 'deck_id', 'card_id')
            ->using(DeckCard::class)
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /**
     * Leader cards of the deck (1 in Premier/Eternal, 2 in Twin Suns); the count is enforced by the format validator
     * Carte leader del mazzo (1 in Premier/Eternal, 2 in Twin Suns); il conteggio lo controlla il validator del formato
     */
    public function leaders()
    {
        return $this->belongsToMany(Card::class, 'deck_cards', 'deck_id', 'card_id')
            ->using(DeckCard::class)
            ->withPivot('quantity')
            ->where('cards.type', 'Leader');
    }

    /**
     * Base card of the deck
     * Carta base del mazzo
     */
    public function baseCard()
    {
        return $this->belongsToMany(Card::class, 'deck_cards', 'deck_id', 'card_id')
            ->using(DeckCard::class)
            ->withPivot('quantity')
            ->where('cards.type', 'Base');
    }

    /**
     * Loans recorded for this deck (the copies that cover it only)
     * Prestiti segnati per questo mazzo (le copie che coprono solo lui)
     */
    public function cardLoans()
    {
        return $this->hasMany(CardLoan::class);
    }

    public function previousVersion()
    {
        return $this->belongsTo(Deck::class, 'previous_version_id');
    }

    public function nextVersion()
    {
        return $this->hasOne(Deck::class, 'previous_version_id');
    }
}
