# Piano 32 — Lista desideri

## Analisi (in parole semplici)

Un elenco personale delle carte che vuoi procurarti, indipendente dai mazzi, con la quantità desiderata. Ogni riga ha
il pulsante "Comprata +1" (con la scelta della variante, come nelle carte mancanti): quando una carta entra nella
collezione **esce dai desideri**.

Decisioni:
- il desiderio è per **carta originale** (vale qualunque versione), come le proxy;
- aggiungere alla collezione qualunque versione di quella carta (dalla lista desideri, dalle carte mancanti o a mano dalla collezione) toglie **tutta** la riga dei desideri;
- mettere la quantità a 0 in collezione **non** tocca i desideri;
- la lista si può copiare e scaricare nello stesso formato di quella delle mancanti.

## Passi

### 1. Database e modello
- Migrazione `2026_12_15_100000_create_wishlist_cards_table`: `id`, `user_id` (FK, cascade), `card_id` string(20) (FK a `cards`, cascade), `quantity` unsignedSmallInteger, timestamps, `UNIQUE(user_id, card_id)`.
- `App\Models\WishlistCard` (`$fillable`, `card()`, `user()`) e `User::wishlistCards()`.
- `WishlistCard::forgetFor(User $user, Card $card): bool`: elimina la riga di `$card->original_card_id ?? $card->id`; restituisce se ha tolto qualcosa.

### 2. Collezione toglie dai desideri (`CollectionController`)
- `add()`: dentro la transazione, dopo il salvataggio, `WishlistCard::forgetFor(...)`.
- `update()`: se la quantità è maggiore di 0, stesso richiamo.
- Entrambe rispondono anche con `wishlist_removed` (booleano).

### 3. `WishlistController` e rotte (login + email verificata)
- `GET /desideri` (`wishlist.index`): carte nell'ordine di default di `CardBuilder`, con quantità, varianti acquistabili (come `gap`) e righe di testo per la lista da copiare. Numero con gli zeri iniziali fino alle cifre del numero più alto dell'espansione (stessa regola del piano 23: le due logiche vanno tenute uguali).
- `PATCH /desideri` (`wishlist.adjust`): `card_id` originale (`Rule::exists('cards','id')->whereNull('original_card_id')`) e `delta` ≠ 0, minimo 0 (a 0 la riga si elimina), massimo 65535; modello di `ProxyController::adjust`.

### 4. Viste
- `wishlist/index.blade.php`: elenco con `<x-card>`; sotto ogni carta quantità con `−`/`+`, "Togli" e `<x-gap-actions :proxy="false" :loan="false">` ("Comprata +1" e menu varianti). Script proprio della pagina per `data-gap-add` (richiesta a `collection.add`, poi ricarica la pagina); riquadro "Lista da copiare" con "Copia" e "Scarica .txt".
- `cards/show.blade.php` (solo loggati): pulsante "Aggiungi ai desideri" che diventa "Desiderata ×N" con `−1` e "Togli".
- Navigazione (desktop e menu a comparsa): voce "Desideri" tra "Collezione" e "Ultime uscite", solo loggati.

### 5. Test
- `tests/Feature/Wishlist/WishlistTest.php`: ospiti rifiutati; delta somma, scende, a 0 elimina, tetto; carta variante rifiutata; utenti separati.
- Collezione: `add` di una variante toglie la riga dell'originale; `update` a 0 non toglie; l'`update` a 3 sì; i desideri di un altro utente restano; risposta con `wishlist_removed`.
- Formato delle righe copiabili e zeri iniziali.

### 6. Chiusura
Suite completa, README (database, rotte, comportamento), `todo.md` (anche la voce "Wishlist" del backlog), rinomina in `implementationPlan-V-32-listaDesideri.md`.

## Da provare a mano
Aggiungere una carta ai desideri dalla sua scheda, comprarne una variante dalla lista, copiare la lista.
