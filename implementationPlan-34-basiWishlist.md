# Piano 34 — Basi della lista desideri

## Analisi (in parole semplici)

Oggi basta una copia comprata per far sparire tutto il desiderio, e la pagina dei desideri mostra tutte le carte
insieme. I piani 36–38 possono riempire la lista con migliaia di carte, quindi prima si sistemano queste due cose.

Regole:
- se entrano in collezione K copie (di qualunque versione), il desiderio scende di K; a 0 la riga si elimina;
- abbassare o azzerare una quantità in collezione **non** tocca i desideri;
- la pagina `/desideri` mostra 24 carte per volta; "Copia" e "Scarica .txt" comprendono sempre tutta la lista.

## Passi

### 1. `app/Models/WishlistCard.php`
Sostituire `forgetFor()` con `consume()` (aggiungere `use Illuminate\Support\Facades\DB;`):

```php
/**
 * Lowers the wish for the card (of its original, if it is a variant) by the copies that entered the collection
 * Abbassa il desiderio per la carta (del suo originale, se è una variante) delle copie entrate in collezione
 *
 * @return int|null copie ancora desiderate, null se la carta non era desiderata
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
```

### 2. `app/Http/Controllers/CollectionController.php`
- `add()`: dentro la transazione calcolare le copie davvero aggiunte (`$total - ($row?->quantity ?? 0)`, il tetto
  di 65535 può ridurle) e chiamare `WishlistCard::consume($request->user(), $card, $added)`.
- `update()`: leggere la quantità precedente **prima** di salvare; se la nuova è maggiore chiamare
  `consume()` con la differenza, altrimenti non toccare i desideri.
- Risposta JSON di entrambe: `wishlist_removed` (`$left === 0`) e `wishlist_quantity` (`$left`, può essere `null`).

### 3. `WishlistController::index`
- `$cards = Card::with(['aspects', 'traits'])->whereIn('id', $wishes->keys())->paginate(24);`
  (l'ordinamento di default di `CardBuilder` si applica anche con `paginate`). Le `$variants` si leggono solo per le
  carte della pagina.
- Per `exportRows` e `rarities` usare una query leggera su tutte le carte desiderate:
  `Card::whereIn('id', $wishes->keys())->toBase()->get(['id', 'expansion', 'number', 'name', 'title', 'rarity'])`.
- Se la pagina chiesta è oltre l'ultima (si è tolta l'ultima carta della pagina) e la lista non è vuota,
  rimandare all'ultima pagina.

### 4. Vista `resources/views/wishlist/index.blade.php`
- Sotto la griglia `{{ $cards->links() }}`.
- Il messaggio "Non hai ancora desiderato nessuna carta." compare solo se `$cards->total() === 0`.
- Testo in alto: "Quando compri una carta, in qualunque versione, il desiderio scende di una copia."

### 5. Test
- `tests/Feature/Collection/CollectionTest.php`: aggiornare i test che si aspettano la riga sparita; aggiungere:
  desiderate 3 + 1 comprata = 2; comprata una variante; `PATCH` da 1 a 3 abbassa di 2; `PATCH` da 3 a 1 e a 0 non
  tocca; comprate più copie di quelle desiderate = riga eliminata.
- `tests/Feature/Wishlist/WishlistTest.php`: 30 desideri = 24 in pagina 1 e 6 in pagina 2; `exportRows` ne ha 30.

### 6. Chiusura
`composer test`, README (sezioni "Lista desideri" e "Database"), `todo.md`, rinomina in
`implementationPlan-V-34-basiWishlist.md`.
