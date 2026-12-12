# Piano 23 — Lista delle mancanti, vista "Tutte" e prestiti per mazzo

Pagina interessata: `decks.gap` (`/mazzo/{utente}/{mazzo}/delta/{versione?}`).

## Analisi (in parole semplici)

Oggi la pagina delle carte mancanti confronta il mazzo con quello che hai: carte vere, poi proxy, poi prestiti. Tre limiti:

1. Non si può copiare o scaricare l'elenco di quello che manca (per andare in negozio).
2. Ci sono solo le viste "Mancanti" e "Presenti", non una panoramica.
3. Ai tornei le proxy non valgono. Oggi il pulsante "Prestito" non compare sulle carte coperte da proxy, e il calcolo usa le proxy prima dei prestiti: non si può dire "per questo mazzo queste copie sono prestate" senza togliere le proxy dal profilo.

## Decisioni prese con l'utente

1. **Lista da copiare/scaricare**: parte da "mancanti del tutto" **più** le copie impegnate in altri mazzi montati (per la lista contano solo come mancanti). Due caselle aggiungono le copie coperte da **proxy** e da **prestiti** (4 combinazioni). Filtro per rarità (caselle), che vale solo per la lista, non per la pagina. Formato: `{quantity}x {expansion} {number} {name} - {title} ({rarity})`; senza titolo si toglie anche ` - `. Il numero ha gli zeri iniziali in base al numero di cifre del **numero più alto dell'espansione** (set con 20 carte → 2 cifre, con 256 → 3). Serve per avere liste diverse in negozio (scatolone bulk o raccoglitore).
2. **Vista "Tutte"** (`?mostra=tutte`), accanto a "Mancanti" e "Presenti": una riga per carta con la ripartizione in badge (presente, prestito, proxy, in un altro mazzo, mancante). In **tutte le viste**, se la carta è anche in altri mazzi montati, la riga dice quali (`Anche in: Nome v2 ×3`).
3. **Prestiti per mazzo, proxy per utente.** Ordine per **tutti** i mazzi: possedute → prestate → proxy. Il pulsante "Prestito" compare anche sulle righe coperte da proxy: la proxy resta nel profilo, ma per quel mazzo conta il prestito.
4. **Nuova versione di un mazzo**: i prestiti dell'autore passano alla nuova versione (le carte prese in prestito stanno fisicamente nel mazzo che si sta costruendo).

## Come funziona il calcolo (corretto rispetto alla bozza)

Per il mazzo `D` visto da `U`:

- si parte dai due serbatoi **condivisi** di `U`: copie vere (varianti comprese) e proxy;
- gli altri mazzi assemblati di `U` (non `D`) si servono **in ordine di id**; ognuno consuma, per ogni sua carta: copie vere, poi **i suoi** prestiti, poi proxy. Quello che consumano da vere e proxy si somma in `takenByOthers[carta]`;
- poi `D` consuma da quello che resta: vere, poi i prestiti di `D`, poi proxy;
- se a `D` manca ancora qualcosa, la parte che gli altri mazzi hanno preso (`min(mancanza, takenByOthers)`) è "impegnata in altri mazzi", il resto è "mancante del tutto".

I prestiti di un mazzo non coprono mai un altro mazzo. L'ordine in cui si servono gli altri mazzi conta solo quando le copie non bastano per tutti.

## Step

### Step 1 — Database
Migration `2026_12_12_100000_add_deck_id_to_card_loans_table.php`:
1. `deck_id` (nullable, FK su `decks.id`, `cascadeOnDelete`);
2. backfill dei prestiti esistenti: il mazzo dello stesso utente che contiene la carta (prima gli assemblati, poi l'id più alto); se non c'è resta `null` (la riga non conta in nessun mazzo);
3. **prima** nuovo unique `(user_id, deck_id, card_id, lender_name)`, **poi** si toglie il vecchio `(user_id, card_id, lender_name)` (su MariaDB la FK di `user_id` ha bisogno di un indice che inizi con `user_id`);
4. `down()` rimette il vecchio unique (fallisce se ci sono righe uguali su mazzi diversi).

### Step 2 — Modelli
`CardLoan` (`deck_id` in `$fillable`, `deck()`), `Deck` (`cardLoans()`).

### Step 3 — Controller
- `CardLoanController::store`: `deck_id` obbligatorio (`exists:decks,id`), `Gate::authorize('view', $deck)`, la somma si fa sulla riga `(utente, mazzo, carta, persona)`.
- `DeckController::createVersion`: sposta i prestiti dell'autore alla nuova versione.
- `DeckController::gap`: `?mostra=tutte|mancanti|presenti`, `$breakdown`, `$otherDecks`, prestiti solo del mazzo, `$exportRows` e `$rarities`.

### Step 4 — `DeckGapCalculator`
Come sopra; in più restituisce `needed` (copie richieste per carta) e `otherDecks` (per ogni carta del mazzo: `[deck, version, quantity]` degli altri mazzi assemblati che la contengono).

### Step 5 — Viste
- `decks/gap.blade.php`: terza scheda, vista "Tutte", riga "Anche in", riquadro "Lista da copiare" (Alpine: caselle proxy/prestiti/rarità, anteprima, totale copie, "Copia" e "Scarica .txt").
- `components/gap-actions.blade.php`: flag `buy`, `proxy`, `loan`; il prestito manda anche `deck_id`.
- `components/gap-loan-lines.blade.php` (nuovo): righe `nome ×copie` con "Restituita", riusate in "Coperte da prestiti" e in "Tutte".

### Step 6 — Test
`DeckGapCalculatorTest` (nuovo ordine, prestiti per mazzo, `otherDecks`), `CardLoanTest` (`deck_id`, mazzo non visibile, sposta alla nuova versione), `DeckGapTest` (scheda "Tutte", prestito su riga proxy, `exportRows`, "Anche in"), helper `makeLoan()` con il mazzo.

### Step 7 — Documentazione
README (database, rotte, carte mancanti, test), `todo.md` (sezione 23), poi rinomina in `implementationPlan-V-23-listaMancantiEPrestiti.md`.

## Limiti noti
- Il test della migration di backfill non è scritto (richiederebbe un rollback in SQLite): provarla a mano con `php artisan migrate` su una copia del database.
- I prestiti segnati da un utente su un mazzo di un altro restano sulla versione che stava guardando: se l'autore crea una nuova versione non si spostano.
