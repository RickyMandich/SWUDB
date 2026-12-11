<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Copies of an original card that the user holds on loan from someone else (free-text name, no account needed)
 * Copie di una carta originale che l'utente ha in prestito da qualcun altro (nome libero, non serve un account)
 */
class CardLoan extends Model
{
    protected $fillable = [
        'user_id',
        'card_id',
        'lender_name',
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
