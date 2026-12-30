<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cardmarket price and pairing of one printing. `avg7` is null until Cardmarket gives a value, then it keeps the last
 * valid one (`priced_at` says of when).
 * Prezzo e abbinamento Cardmarket di una stampa. `avg7` è null finché Cardmarket non dà un valore, poi tiene l'ultimo
 * valido (`priced_at` dice di quando).
 */
class CardPrice extends Model
{
    public const SOURCE = 'cardmarket';

    /** Nessun prodotto / no product */
    public const UNMATCHED = 'unmatched';

    /** Scelto a mano (anche "nessun prodotto") / chosen by hand (also "no product") */
    public const MANUAL = 'manual';

    protected $fillable = ['card_id', 'source', 'name_en', 'product_id', 'finish', 'match_status', 'avg7', 'priced_at'];

    protected $casts = [
        'product_id' => 'integer',
        'avg7' => 'float',
        'priced_at' => 'datetime',
    ];

    public function card()
    {
        return $this->belongsTo(Card::class, 'card_id');
    }

    /** Importo in euro all'italiana, "—" se manca / euro amount, "—" when missing */
    public static function format(?float $value): string
    {
        return $value === null ? '—' : '€ '.number_format($value, 2, ',', '.');
    }

    public static function productUrl(int $productId): string
    {
        return 'https://www.cardmarket.com/it/StarWarsUnlimited/Products?idProduct='.$productId;
    }
}
