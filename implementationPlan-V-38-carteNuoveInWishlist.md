# Piano 38 — Carte nuove nei desideri

Richiede il piano 37.

## Analisi (in parole semplici)

Ogni utente sceglie **quante** copie desiderare di ogni carta nuova: un numero per le carte del mazzo e uno per
leader e basi (0 = non aggiungere). Di default è tutto a 0, anche per gli utenti già registrati.

Alla registrazione, dentro "Opzioni avanzate" (chiuse):
- "Aggiungi alla lista desideri tutte le carte che esistono" (una volta sola);
- "Aggiungi in futuro le carte che usciranno";
- due numeri (carte del mazzo; leader e basi), di default 3, validi per entrambe le scelte.

Le due scelte sono indipendenti: si possono volere le carte future senza quelle già uscite.
Niente varianti né segnalini. Una ristampa in un set nuovo conta come carta nuova.

## Passi

### 1. Database e modello
- Migrazione `2026_12_17_100000_add_wishlist_settings_to_users_table`: `wish_new_cards` e
  `wish_new_leaders_bases`, `unsignedTinyInteger`, default 0.
- `User`: aggiungerli a `$fillable` e ai cast (`integer`).

### 2. Profilo
- Partial `profile/partials/update-wishlist-settings-form.blade.php`, incluso in `profile/edit.blade.php` prima di
  "Elimina account".
- `PATCH /profile/wishlist` (`profile.wishlist`), `ProfileController::updateWishlist()`:
  entrambi `required|integer|between:0,99`.
- Sotto il modulo: "Per le carte già uscite usa Completa la collezione nella lista desideri."

### 3. Registrazione
- `auth/register.blade.php`: `<details>` "Opzioni avanzate" con le due caselle (`wish_existing`, `wish_future`) e i
  due numeri (`wish_cards`, `wish_leaders_bases`, default 3).
- `RegisteredUserController::store`: validare (`nullable|boolean`, `nullable|integer|between:0,99`); se
  `wish_future` salvare i due numeri sull'utente; se `wish_existing` chiamare `WishlistFiller::fill()`.

### 4. Import
`WishlistFiller::addNewCards(Carbon $since)`:

```php
public function addNewCards(Carbon $since): void
{
    $cards = DB::table('cards')->where('created_at', '>=', $since)->whereNull('original_card_id')
        ->whereIn('type', Card::DECK_TYPES)->get(['id', 'type']);
    if ($cards->isEmpty()) {
        return;
    }

    User::where(fn ($q) => $q->where('wish_new_cards', '>', 0)->orWhere('wish_new_leaders_bases', '>', 0))
        ->chunkById(100, function ($users) use ($cards) {
            foreach ($users as $user) {
                $rows = $cards->map(fn ($card) => [
                    'user_id' => $user->id,
                    'card_id' => $card->id,
                    'quantity' => in_array($card->type, ['Leader', 'Base']) ? $user->wish_new_leaders_bases : $user->wish_new_cards,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->filter(fn (array $row) => $row['quantity'] > 0);

                // insertOrIgnore: un desiderio già presente resta com'è, e rieseguire il passo non cambia nulla
                $rows->chunk(500)->each(fn ($chunk) => DB::table('wishlist_cards')->insertOrIgnore($chunk->values()->all()));
            }
        });
}
```

In `ImportCardsFromSwuApiJob::finish()`, prima di `sendNotifications()`:
`app(WishlistFiller::class)->addNewCards($since);`

Limite noto (come per il riepilogo dello scan): se si riparte con `cards:scan --page=N`, contano solo le carte
create da quel momento. Chi vuole recupera con "Completa la collezione".

### 5. Test
- `ProfileTest`: salvataggio e valori non validi.
- `RegistrationTest`: senza opzioni nessun desiderio; solo esistenti; solo future; entrambe.
- `ImportCardsFromSwuApiJobTest`: carte nuove aggiunte solo a chi l'ha chiesto, niente varianti né segnalini,
  desideri esistenti invariati, seconda scansione senza effetti.

### 6. Chiusura
`composer test`, `php artisan migrate` in locale (sulla VM lo fa `post-deploy.sh`), README (profilo,
registrazione, scansione carte, database, rotte), `todo.md`, rinomina in
`implementationPlan-V-38-carteNuoveInWishlist.md`.
