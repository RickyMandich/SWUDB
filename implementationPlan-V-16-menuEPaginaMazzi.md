# Implementation plan 16 — Menu e pagina mazzi

> Parte dell'indice [`implementationPlan-V-ricostruzioneUnlimitedDB.md`](implementationPlan-V-ricostruzioneUnlimitedDB.md). Data: 2026-12-10.

## In parole semplici
Nel menu mancano le voci per arrivare a **Mazzi** e **Collezione**. Nella lista mazzi non ci sono scorciatoie, e da telefono tre cose non vanno:
la tabella dei mazzi esce dallo schermo, i pulsanti in cima alla pagina di un mazzo escono dallo schermo, e nell'editor i nomi delle carte diventano "L…".

## Step 1 — Menu (`layouts/navigation.blade.php`)
- "Mazzi" per tutti (anche ospiti), "Collezione" solo per chi è loggato, nel menu desktop e in quello mobile.
- Le voci di amministrazione (utenti, errori, espansioni) passano nel menu a tendina col proprio nome su desktop: con due voci in più la barra non ci starebbe.

## Step 2 — Pulsanti su ogni mazzo (`decks/index.blade.php`)
Scelti dall'utente: **Vedi** (tutti), **Modifica** (solo i propri), **Copia** e **Carte mancanti** (loggati).

## Step 3 — Telefono
- `/mazzi`: la tabella diventa un elenco di schede che vanno a capo.
- `decks/show`: i pulsanti dell'intestazione vanno a capo.
- `decks/edit`: nome della carta su una riga intera, tipo e quantità sotto.
- `<x-deck-cover>`: la scritta "Nessuna base." non resta più coperta dal leader.

## Step 4 — Test
In `DeckPagesTest`: pulsanti visibili al proprietario, a un altro utente e a un ospite; voci del menu per ospite e loggato.

## Esito (2026-12-10)
Tutti gli step fatti. In più: il menu passa a comparsa sotto i 768px (a 700px si sovrapponeva al nome utente) e sono stati riparati gli interruttori della curva dei costi.
