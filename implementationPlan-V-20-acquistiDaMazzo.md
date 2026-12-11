# Piano 20 — Acquisti dalla pagina "carte mancanti" (`decks.gap`)

## Obiettivo
In `/mazzo/{utente}/{mazzo}/delta/{versione?}` ogni carta della lista (mancante o impegnata altrove) ha un pulsante per segnare l'acquisto direttamente nella collezione, senza passare da `/collezione`. Pensato per l'uso in negozio dal telefono.

## Decisioni (dall'utente, 2026-12-11)
- La pagina è `decks.gap`, non `decks.edit`.
- Pulsante diviso: il principale aggiunge **1 copia della versione base** (la carta originale), la freccia apre un menu con le **varianti** della carta (Hyperspace, Showcase, promo...) e ne aggiunge 1 della variante scelta.
- Le varianti si sommano alla carta originale nel calcolo (`DeckGapCalculator`), quindi comprare una variante copre la mancanza.

## Scelte tecniche
- Nuova rotta `POST /collezione/aggiungi` (`collection.add`, gruppo `auth` + `verified`), `CollectionController::add`: `card_id` (esistente, originale o variante) e `quantity` (intero 1–65535, default 1). **Somma** alla quantità esistente (a differenza di `PATCH /collezione`, che sostituisce), dentro una transazione, con tetto a 65535 (colonna `unsignedSmallInteger`). Risposta JSON `{status, card_id, quantity}` con il nuovo totale della riga.
- Perché una rotta nuova: il `PATCH` esistente imposta il valore assoluto letto dal campo; per il +1 in negozio un valore assoluto è fragile (due schede aperte, valore a schermo non aggiornato).
- Dopo ogni azione la pagina si ricarica **conservando la posizione di scorrimento** (`sessionStorage`): il calcolo di mancanti/presenti/impegnate è tutto lato server (`DeckGapCalculator`) e rifarlo in JavaScript lo duplicherebbe.
- `DeckController::gap` carica anche le varianti delle carte mostrate (`$variants`, raggruppate per `original_card_id`).
- Componente `resources/views/components/gap-actions.blade.php` (Alpine) con i pulsanti per riga; i piani 21 e 22 vi aggiungono Proxy e Prestito.
- Il menu delle varianti compare solo se la carta ha varianti.

## Step
1. `CollectionController::add` + rotta `collection.add`.
2. `DeckController::gap`: passare `$variants`.
3. Componente `gap-actions` (pulsante diviso + menu) e script della pagina (`fetch` + ricarica con scorrimento ricordato) in `decks/gap.blade.php`; i controlli stanno solo sulle sezioni "Mancanti del tutto" e "Impegnate in altri mazzi assemblati".
4. Test Pest (`tests/Feature/Collection/CollectionTest.php` e `tests/Feature/Decks/DeckGapTest.php`): somma e non sostituzione, tetto a 65535, utenti separati, ospiti respinti, quantità non valida, carta sconosciuta, la pagina offre le varianti, una variante acquistata copre la mancanza.
5. README (rotte, collezione, pagina gap), `todo.md`, rinomina in `implementationPlan-V-20-acquistiDaMazzo.md`.

## Fuori piano
Aggiornamento senza ricarica della pagina (richiederebbe di duplicare in JavaScript la logica di `DeckGapCalculator`).
