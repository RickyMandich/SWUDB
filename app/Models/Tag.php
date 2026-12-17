<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Tag extends Model
{
    /** Maximum number of tags on a deck / Massimo di tag su un mazzo */
    public const MAX_PER_DECK = 5;

    protected $fillable = ['name', 'slug', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function decks()
    {
        return $this->belongsToMany(Deck::class, 'deck_tag');
    }

    /**
     * Tags the owner of the deck can pick: the default ones, those already on the owner's decks and those used by public decks
     * Tag scelti dal proprietario: quelli di base, quelli già sui suoi mazzi e quelli usati da mazzi pubblici
     */
    public function scopeSelectable(Builder $query, Deck $deck): void
    {
        $query->where(fn (Builder $q) => $q->where('is_default', true)
            ->orWhereHas('decks', fn (Builder $d) => $d->where('decks.is_public', true)->orWhere('decks.user_id', $deck->user_id)))
            ->orderByDesc('is_default')->orderBy('name');
    }

    /**
     * Tags of the list filter: the default ones and those on decks the person can see
     * Tag del filtro in lista: quelli di base e quelli su mazzi che la persona può vedere
     */
    public function scopeFilterOptions(Builder $query, ?User $user): void
    {
        $query->where(fn (Builder $q) => $q->where('is_default', true)
            ->orWhereHas('decks', fn (Builder $d) => $d->visibleTo($user)))
            ->orderByDesc('is_default')->orderBy('name');
    }

    /**
     * Ids of the tags a deck is saved with: the ticked ones (only those the owner can pick) plus the new names typed in, created if missing
     * Id dei tag con cui si salva un mazzo: quelli spuntati (solo tra quelli scelti dal proprietario) più i nomi nuovi scritti, creati se mancano
     *
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     *
     * @throws ValidationException if a name is too short or too long, or the deck gets more than MAX_PER_DECK tags
     */
    public static function idsFromInput(Deck $deck, array $ids, ?string $newNames): array
    {
        $result = static::selectable($deck)->whereIn('id', $ids)->pluck('id')->all();

        $names = collect(preg_split('/[,;\n]+/', (string) $newNames) ?: [])
            ->map(fn ($name) => trim(preg_replace('/\s+/u', ' ', $name)))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name));

        foreach ($names as $name) {
            if (mb_strlen($name) < 2 || mb_strlen($name) > 30) {
                throw ValidationException::withMessages(['new_tags' => "Il tag \"{$name}\" deve avere da 2 a 30 caratteri."])->errorBag('settings');
            }
            $tag = static::firstOrCreate(['slug' => mb_strtolower($name)], ['name' => $name]);
            $result[] = $tag->id;
        }

        $result = array_values(array_unique($result));
        if (count($result) > static::MAX_PER_DECK) {
            throw ValidationException::withMessages(['tags' => 'Un mazzo può avere al massimo '.static::MAX_PER_DECK.' tag.'])->errorBag('settings');
        }

        return $result;
    }

    /**
     * Removes the custom tags no deck uses any more
     * Toglie i tag personalizzati che nessun mazzo usa più
     */
    public static function pruneUnused(): void
    {
        static::where('is_default', false)->whereDoesntHave('decks')->delete();
    }
}
