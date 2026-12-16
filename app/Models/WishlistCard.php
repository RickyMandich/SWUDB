<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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
     * Lowers the wish for the card (of its original, if it is a variant) by the copies that entered the collection; at zero the row is deleted
     * Abbassa il desiderio per la carta (del suo originale, se è una variante) delle copie entrate in collezione; a zero la riga si elimina
     *
     * @return int|null copies still wished, null if the card was not wished / copie ancora desiderate, null se la carta non era desiderata
     */
    public static function consume(User $user, Card $card, int $copies): ?int
    {
        $key = ['user_id' => $user->id, 'card_id' => $card->original_card_id ?? $card->id];

        return DB::transaction(function () use ($key, $copies) {
            $row = static::where($key)->lockForUpdate()->first();
            if (! $row) {
                return null;
            }

            $left = max(0, $row->quantity - $copies);
            $left === 0 ? static::where($key)->delete() : static::where($key)->update(['quantity' => $left]);

            return $left;
        });
    }
}
