<?php

namespace App\Models;

use App\Enums\DeckFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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
        'source_url',
        'source_deck_id',
        'source_synced_at',
    ];

    protected $casts = [
        'format' => DeckFormat::class,
        'is_public' => 'boolean',
        'assembled' => 'boolean',
        'source_synced_at' => 'datetime',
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
     * Creates the next version of this deck (same cards, tags and source link). "Assembled" and the author's loans
     * move to it, because the physical deck is one only
     * Crea la versione successiva del mazzo (stesse carte, tag e link di origine). "Assemblato" e i prestiti
     * dell'autore passano a lei, perché il mazzo fisico è uno solo
     */
    public function createNextVersion(): self
    {
        return DB::transaction(function () {
            $next = $this->replicate();
            $next->version = $this->version + 1;
            $next->previous_version_id = $this->id;
            $next->save();
            $next->tags()->sync($this->tags()->pluck('tags.id'));
            $this->update(['assembled' => false]);

            // Snapshot delle sole ~25-30 righe di deck_cards
            $next->cards()->attach($this->cards()->get()
                ->mapWithKeys(fn (Card $card) => [$card->id => ['quantity' => $card->pivot->quantity]])->all());

            $next->sideboard()->attach($this->sideboardQuantities());

            CardLoan::where('user_id', $this->user_id)->where('deck_id', $this->id)->update(['deck_id' => $next->id]);

            return $next;
        });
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
            ->withTimestamps()
            ->withDefaultOrder();
    }

    /**
     * Sideboard cards: a separate table, so `cards()` stays the main deck only
     * Carte della sideboard: tabella a parte, così `cards()` resta il solo mazzo principale
     */
    public function sideboard()
    {
        return $this->belongsToMany(Card::class, 'deck_sideboard_cards', 'deck_id', 'card_id')
            ->withPivot('quantity')
            ->withTimestamps()
            ->withDefaultOrder();
    }

    /**
     * Sideboard as `[card_id => ['quantity' => n]]`, ready for attach()/sync()
     * Sideboard come `[card_id => ['quantity' => n]]`, pronta per attach()/sync()
     *
     * @return array<string, array{quantity: int}>
     */
    public function sideboardQuantities(): array
    {
        return $this->sideboard()->get()
            ->mapWithKeys(fn (Card $card) => [$card->id => ['quantity' => (int) $card->pivot->quantity]])->all();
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
            ->where('cards.type', 'Leader')
            ->withDefaultOrder();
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
            ->where('cards.type', 'Base')
            ->withDefaultOrder();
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
