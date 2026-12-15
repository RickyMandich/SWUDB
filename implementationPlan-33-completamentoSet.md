# Piano 33 — Completamento dei set

## Analisi (in parole semplici)

Una pagina che dice, per ogni set, quante carte hai su quante esistono ("SOR: 180 su 252"), con barra e
percentuale, e un collegamento per vedere le mancanti.

Regole:
- si contano le carte **originali**: averne una qualunque versione (normale, Hyperspace, Showcase...) vale come averla;
- i set sono le espansioni principali (`group_main_expansion` vuoto o uguale al proprio codice); le carte promo
  non gonfiano il totale;
- i set senza carte non compaiono; ordine per data di uscita (`legal_date`) dal più recente.

## Passi

### 1. Servizio `app/Services/SetCompletion.php`
`forUser(User $user): Collection` con una riga per set: `set`, `total`, `owned`, `missing`, `percent`.
Due query, il resto in PHP (stesso risultato su MariaDB e SQLite):
1. originali delle espansioni principali, raggruppate per codice: totale per set;
2. `CollectionCard` dell'utente unita a `cards`, `selectRaw('COALESCE(cards.original_card_id, cards.id) as base_id')->distinct()`; poi si contano gli originali posseduti per set.

### 2. Elenco delle mancanti in `/collezione`
- Nuovo parametro `stato` in `CollectionController::index`: `tutte` (default, come oggi, varianti comprese), `possedute`, `mancanti`.
- Con `possedute` o `mancanti` si mostrano solo gli originali (`originals()`): posseduta = ha una riga di collezione dell'utente per sé o per una sua variante (`whereHas('collectionCards', ...)->orWhereHas('variants.collectionCards', ...)`); `mancanti` è il contrario (`whereDoesntHave` su entrambe).
- `stato` non entra in `CardSearch::FILTER_KEYS` (vale solo per la collezione) e si conserva con `withQueryString()`.
- Vista: tre pulsanti "Tutte / Possedute / Mancanti" sopra il filtro.

### 3. Pagina `/collezione/set`
- Rotta `collection.sets` (login + email verificata), `CollectionController::sets`.
- Vista `collection/sets.blade.php`: per ogni set nome del codice, `posseduti / totali`, barra, percentuale, link "Vedi le mancanti" (`collection.index` con `espansioni[]=CODICE&stato=mancanti`); in alto il riepilogo complessivo.
- Link "Completamento dei set" nell'header di `collection/index`.

### 4. Test
- `tests/Feature/Services/SetCompletionTest.php`: una variante vale come l'originale; due versioni della stessa carta contano una volta; le promo non entrano; collezione di un altro utente ignorata; nessuna carta posseduta = 0 %; set senza carte omessi.
- `tests/Feature/Collection/CollectionTest.php`: `stato=mancanti` e `stato=possedute`; pagina `/collezione/set` rifiutata agli ospiti e con i numeri attesi.

### 5. Chiusura
Suite completa, README, `todo.md`, rinomina in `implementationPlan-V-33-completamentoSet.md`.
