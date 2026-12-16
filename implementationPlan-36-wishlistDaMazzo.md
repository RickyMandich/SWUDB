# Piano 36 — Mancanti di un mazzo nei desideri

Richiede il piano 34.

## Analisi (in parole semplici)

Nella pagina delle carte mancanti un pulsante "Aggiungi ai desideri" apre un riquadro (modale) con l'elenco delle
carte e delle copie che verranno aggiunte. In cima tre caselle:

| Casella | Di default |
|---|---|
| Includi le carte di cui ho solo una proxy | accesa |
| Includi le carte che ho in prestito | accesa |
| Includi le carte che sono in altri mazzi | spenta |

Il desiderio di ogni carta diventa **almeno** la quantità mostrata: se è già più alto resta com'è, quindi premere
due volte (o usare due mazzi) non somma.

Copie da desiderare per carta, con `proxyMancanti = min(proxy, missing)`:

```
quantità = missing − (proxy spenta ? proxyMancanti : 0)
         + (altri mazzi ? reserved − (proxy spenta ? proxy − proxyMancanti : 0) : 0)
         + (prestate ? loaned : 0)
```

## Passi

### 1. Servizio `app/Services/WishlistFiller.php`
- `static fromGap(array $gap, bool $proxy, bool $reserved, bool $loaned): array` (`card_id => copie`, solo valori
  positivi) con la formula sopra, sulle chiavi `missing`, `reservedElsewhere`, `loaned`, `proxy` di
  `DeckGapCalculator::forDeck()`.
- `raise(User $user, array $quantities): int`: in una transazione, per ogni carta
  `WishlistCard::updateOrCreate` con `min(65535, max(attuale, nuova))`; ritorna quante righe sono cambiate.

### 2. Rotta e controller
- `routes/web.php`, nel gruppo `auth` + `verified`: `Route::post('/desideri/mazzo', [WishlistController::class, 'fromDeck'])->name('wishlist.from-deck');`
- `fromDeck()`: valida `deck_id` (`exists:decks,id`), `include_proxy`, `include_reserved`, `include_loaned`
  (`required|boolean`); `Gate::authorize('view', $deck)`; ricalcola il confronto lato server (non si fida
  dell'elenco del browser), chiama `fromGap()` e `raise()`; risponde `{status, changed}`.

### 3. `DeckController::gap`
- Aggiungere `'id' => $card->id` a ogni riga di `exportRows`.
- Passare `$wishes` (`pluck('quantity', 'card_id')` dei desideri dell'utente).

### 4. Vista `decks/gap.blade.php`
- Contenitore `x-data="deckWishlist(rows, wishes)"` con il pulsante (mostrato se `exportRows` non è vuoto):
  `@click="$dispatch('open-modal', 'deck-wishlist')"`.
- `<x-modal name="deck-wishlist" maxWidth="lg">`: titolo, tre checkbox (`x-model` `proxy` = true, `loaned` = true,
  `reserved` = false), elenco scorrevole (`max-h-80 overflow-y-auto`) con `quantità × nome (espansione numero)` e
  "già desiderate N" quando serve, totale carte e copie, "Annulla" e "Aggiungi" (disabilitato a elenco vuoto).
- "Aggiungi": `POST` a `wishlist.from-deck` con `deck_id: GAP_DECK_ID` e le tre caselle; poi ricarica.
- La formula in JavaScript è la stessa di `fromGap()`: se cambia una, cambia l'altra (scriverlo nei commenti).

### 5. Test
- `tests/Feature/Services/WishlistFillerTest.php`: ogni combinazione delle caselle; proxy divise tra mancanti e
  impegnate; `raise()` non abbassa e non somma.
- `tests/Feature/Wishlist/WishlistTest.php`: ospite rifiutato; mazzo privato altrui = 403; due invii = stesse
  quantità; il confronto usa la collezione di chi guarda.

### 6. Chiusura
`composer test`, prova a mano del riquadro da telefono e in tema scuro, README (rotte e carte mancanti),
`todo.md`, rinomina in `implementationPlan-V-36-wishlistDaMazzo.md`.
