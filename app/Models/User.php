<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasRoles;
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        // le righe le toglie la chiave esterna: i file dei token no, quindi si cancellano qui
        static::deleted(fn (User $user) => Storage::disk('public')->deleteDirectory("tokens/{$user->id}"));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'wish_new_cards',
        'wish_new_leaders_bases',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'wish_new_cards' => 'integer',
            'wish_new_leaders_bases' => 'integer',
        ];
    }

    /**
     * Decks of the user (one row per version)
     * Mazzi dell'utente (una riga per versione)
     */
    public function decks(): HasMany
    {
        return $this->hasMany(Deck::class);
    }

    /**
     * Cards in the user's collection (one row per card)
     * Carte nella collezione dell'utente (una riga per carta)
     */
    public function collectionCards(): HasMany
    {
        return $this->hasMany(CollectionCard::class);
    }

    /**
     * Proxies owned by the user (one row per original card)
     * Proxy possedute dall'utente (una riga per carta originale)
     */
    public function proxyCards(): HasMany
    {
        return $this->hasMany(ProxyCard::class);
    }

    /**
     * Copies the user holds on loan from other players (one row per card and lender)
     * Copie che l'utente ha in prestito da altri giocatori (una riga per carta e per chi presta)
     */
    public function cardLoans(): HasMany
    {
        return $this->hasMany(CardLoan::class);
    }

    /**
     * Cards the user wants to get (wishlist)
     * Carte che l'utente vuole procurarsi (lista desideri)
     */
    public function wishlistCards(): HasMany
    {
        return $this->hasMany(WishlistCard::class);
    }

    /**
     * Token images uploaded by the user
     * Immagini dei token caricate dall'utente
     */
    public function customTokens(): HasMany
    {
        return $this->hasMany(CustomToken::class);
    }
}
