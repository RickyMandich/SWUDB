<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Proxies owned by a user for an original card: they cover missing copies in any deck
 * Proxy possedute da un utente per una carta originale: coprono le copie mancanti in qualunque mazzo
 */
class ProxyCard extends Model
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
}
