<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Copies of an original card that the user holds on loan from someone else (free-text name, no account needed), for ONE deck
 * Copie di una carta originale che l'utente ha in prestito da qualcun altro (nome libero, non serve un account), per UN solo mazzo
 */
class CardLoan extends Model
{
    protected $fillable = [
        'user_id',
        'deck_id',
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

    /**
     * Deck the loan is for (null for old loans that no deck contained when the column was added)
     * Mazzo per cui è il prestito (null per i vecchi prestiti che nessun mazzo conteneva quando è stata aggiunta la colonna)
     */
    public function deck()
    {
        return $this->belongsTo(Deck::class);
    }
}
