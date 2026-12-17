# 23 — Lista mancanti, vista "Tutte", prestiti per mazzo

Piano: [`implementationPlan-V-23-listaMancantiEPrestiti.md`](../implementationPlan-V-23-listaMancantiEPrestiti.md)

[← Torna al todo generale](../todo.md)

## 23 — Lista delle mancanti, vista "Tutte" e prestiti per mazzo ✅ `implementationPlan-V-23-listaMancantiEPrestiti.md` (codice applicato il 2026-12-12; verifiche confermate il 2026-12-14)
- [x] Step 1 Migration `2026_12_12_100000_add_deck_id_to_card_loans_table`: `deck_id` nullable (FK, cascade), backfill dei prestiti esistenti sul mazzo dell'utente che contiene la carta, nuovo unique `(user_id, deck_id, card_id, lender_name)` creato prima di togliere il vecchio
- [x] Step 2 `CardLoan::deck()`, `Deck::cardLoans()`
- [x] Step 3 `CardLoanController::store` con `deck_id` obbligatorio e mazzo visibile (`Gate::authorize('view')`); `DeckController::createVersion` sposta i prestiti dell'autore alla nuova versione
- [x] Step 4 `DeckGapCalculator` riscritto: ordine vere → prestiti → proxy per tutti i mazzi, prestiti legati al mazzo, gli altri mazzi assemblati si servono per primi in ordine di id; nuove chiavi `needed` e `otherDecks`
- [x] Step 5 `DeckController::gap`: `?mostra=tutte`, `$breakdown`, prestiti del solo mazzo, `$otherDecks`, `$exportRows` (numeri con zeri iniziali in base al numero più alto dell'espansione) e `$rarities`
- [x] Step 6 Viste: scheda "Tutte", riga "Anche in", riquadro "Lista da copiare o scaricare" (caselle proxy/prestiti/rarità, Copia, Scarica .txt), `<x-gap-actions>` con i flag `buy`/`proxy`/`loan` (il prestito compare anche sulle righe coperte da proxy), nuovo `<x-gap-loan-lines>`
- [x] Step 7 Test: `DeckGapCalculatorTest` (nuovo ordine, prestiti per mazzo, `otherDecks`), `CardLoanTest` (`deck_id`, per mazzo, visibilità, nuova versione), `DeckGapTest` (vista "Tutte", prestito su proxy, `exportRows`, "Anche in"), helper `makeLoan()` con il mazzo
- [x] Step 8 README e `todo.md`
- [x] Rilanciare la suite da host (`composer test`)
- [x] Provare a mano la migration su una copia del database con prestiti già presenti (il backfill non ha un test automatico)
- [x] Provare a mano nel browser: Copia e Scarica .txt con le tre combinazioni di caselle, vista "Tutte", prestito su una carta coperta da proxy
- Limite noto: i prestiti segnati da un utente su un mazzo di un altro restano sulla versione che guardava, non seguono le nuove versioni dell'autore
