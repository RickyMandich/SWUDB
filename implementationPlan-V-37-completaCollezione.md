# Piano 37 — Completa la collezione fino a N copie

Richiede i piani 34 e 36 (servizio `WishlistFiller`).

## Analisi (in parole semplici)

In `/desideri` un pulsante "Completa la collezione" con due numeri: copie per le carte del mazzo e copie per leader
e basi, entrambi **3** di default.

Dopo il tasto, per ogni carta vale una di queste due cose:
- possedute + desiderate = N;
- possedute ≥ N e desiderate = 0.

Quindi le quantità desiderate vengono **riscritte**, anche se erano più alte (per questo il tasto chiede conferma).

- "Possedute" conta tutte le versioni della carta.
- I segnalini sono esclusi.
- Con 0 in uno dei due campi quel tipo di carta non viene toccato.

## Passi

### 1. Tipi di carta da mazzo
Spostare `DeckController::DECK_CARD_TYPES` in `Card::DECK_TYPES` (pubblica) e usarla in entrambi i punti.

### 2. `WishlistFiller::fill()`

```php
/** @return int carte desiderate dopo il completamento */
public function fill(User $user, int $copies, int $leaderBaseCopies): int
{
    return DB::transaction(function () use ($user, $copies, $leaderBaseCopies) {
        $owned = DB::table('collection_cards')
            ->join('cards', 'cards.id', '=', 'collection_cards.card_id')
            ->where('collection_cards.user_id', $user->id)
            ->selectRaw('COALESCE(cards.original_card_id, cards.id) as base_id, SUM(collection_cards.quantity) as qty')
            ->groupByRaw('COALESCE(cards.original_card_id, cards.id)')
            ->pluck('qty', 'base_id');

        $wished = 0;
        DB::table('cards')->whereNull('original_card_id')->whereIn('type', Card::DECK_TYPES)
            ->select('id', 'type')
            ->chunkById(500, function ($cards) use ($user, $owned, $copies, $leaderBaseCopies, &$wished) {
                $upsert = [];
                $delete = [];
                foreach ($cards as $card) {
                    $target = in_array($card->type, ['Leader', 'Base']) ? $leaderBaseCopies : $copies;
                    if ($target === 0) {
                        continue;
                    }
                    $missing = max(0, $target - (int) ($owned[$card->id] ?? 0));
                    if ($missing === 0) {
                        $delete[] = $card->id;
                    } else {
                        $upsert[] = ['user_id' => $user->id, 'card_id' => $card->id, 'quantity' => $missing];
                        $wished++;
                    }
                }
                WishlistCard::where('user_id', $user->id)->whereIn('card_id', $delete)->delete();
                WishlistCard::upsert($upsert, ['user_id', 'card_id'], ['quantity']);
            }, 'id');

        return $wished;
    });
}
```

### 3. Rotta, controller, vista
- `POST /desideri/completa` (`wishlist.fill`, gruppo `auth` + `verified`).
- `WishlistController::fill()`: `copie` e `copie_leader_basi` `required|integer|between:0,99`; chiama `fill()` e
  torna a `wishlist.index` con un messaggio ("Lista aggiornata: N carte desiderate"; controllare quale chiave di
  sessione legge `<x-flash-message>`).
- `wishlist/index.blade.php`: riquadro con i due campi numerici (`value="3"`, `min="0"`, `max="99"`) e il pulsante;
  `onsubmit="return confirm('Le quantità desiderate verranno ricalcolate. Continuare?')"`.

### 4. Test (`WishlistFillerTest`, `WishlistTest`)
- Esempio: Luke 1, Vader 2, Leia 3 copie, N = 3 → desiderati 2 Luke, 1 Vader, nessuna Leia.
- Le varianti contano; un desiderio più alto viene abbassato; segnalini esclusi; leader e basi usano il loro
  numero; 0 non tocca; gli altri utenti non cambiano; ospiti rifiutati.

### 5. Chiusura
`composer test`, prova a mano con tutto il catalogo (tempo di risposta sulla VM da 1 GB), README, `todo.md`,
rinomina in `implementationPlan-V-37-completaCollezione.md`.
