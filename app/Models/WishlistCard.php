<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Copies of an original card a user wants to get: any version of the card satisfies the wish
 * Copie di una carta originale che l'utente vuole procurarsi: vale qualunque versione della carta
 */
class WishlistCard extends Model
{
    protected $fillable = [
        'user_id',
        'card_id',
        'quantity',
    ];

    public function card()
    {
        return $this->belongsTo(Card::class, 'card_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Removes the whole wish for the card (of its original, if it is a variant): used when a copy enters the collection
     * Toglie tutto il desiderio per la carta (del suo originale, se è una variante): si usa quando una copia entra in collezione
     *
     * @return bool whether something was removed / se ha tolto qualcosa
     */
    public static function forgetFor(User $user, Card $card): bool
    {
        return static::where('user_id', $user->id)
            ->where('card_id', $card->original_card_id ?? $card->id)
            ->delete() > 0;
    }
}
