# 22 — Prestiti di carte

Piano: [`implementationPlan-V-22-prestitiCarte.md`](../implementationPlan-V-22-prestitiCarte.md)

[← Torna al todo generale](../todo.md)

## 22 — Prestiti di carte ✅ `implementationPlan-V-22-prestitiCarte.md` (chiuso il 2026-12-11)
- [x] Step 1 Migration `2026_12_11_100100_create_card_loans_table`, modello `CardLoan`, `User::cardLoans()` (aggiunta il 2026-12-11)
- [x] Step 2 `DeckGapCalculator` con la terza fonte (prestiti) e la chiave `loaned`
- [x] Step 3 `CardLoanController` (`store`, `destroy`) e rotte `POST /prestiti`, `DELETE /prestiti/{loan}`
- [x] Step 4 `DeckController::gap`: `loaned`, righe di prestito (`$loanLines`) e nomi suggeriti (`$lenderNames`)
- [x] Step 5 Vista (2026-12-11): pulsante "Prestito" in `gap-actions` con riquadro nome/copie nel flusso della riga (non assoluto, per non uscire dallo schermo del telefono), `<datalist id="lender-names">` unico per la pagina, tessera "Prestiti" (griglia a 6 colonne), sezione "Coperte da prestiti" con righe `nome ×copie` e "Restituita", script `data-gap-loan` e `data-gap-return`
- [x] Step 6 Test (2026-12-11): `tests/Feature/Loans/CardLoanTest.php`, casi sui prestiti in `DeckGapCalculatorTest` e `DeckGapTest`, helper `makeLoan()` in `tests/Pest.php`
- [x] Step 7 README e `todo.md` (2026-12-11)
- [x] Suite rilanciata da host il 2026-12-11: 260 passati, 1 saltato, nessun fallito; piano rinominato in `implementationPlan-V-22-prestitiCarte.md`
- [x] (2026-12-17) Pulsante "restituisci tutto a {nome}", solo per il mazzo aperto. Da provare a mano
