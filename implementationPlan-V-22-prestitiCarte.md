# Piano 22 — Prestiti di carte per i tornei

## Obiettivo
Segnare le carte che al momento si hanno **in prestito da altri giocatori** per coprire le mancanze di un mazzo (tipicamente per un torneo), con il nome di chi le ha prestate per restituirle più comodamente.

## Decisioni (dall'utente, 2026-12-11)
- Si traccia solo "nel mio mazzo ho carte di qualcun altro": **niente** tracciamento di dove stanno le carte di chi presta, niente utenti collegati, solo un nome libero (non tutti i giocatori hanno un account).
- Nessun torneo e nessuna data: a fine torneo le righe si **cancellano**. I timestamp ci sono comunque (`created_at`/`updated_at`).
- Si gestiscono da `decks.gap`.
- Non sono legati a un mazzo: sono per utente e per carta, come le proxy.

## Modello dati
Tabella `card_loans`: `id`, `user_id` (FK, cascade), `card_id` (FK su `cards.id`, cascade; sempre la carta **originale**: per il mazzo una copia prestata vale come l'originale), `lender_name` (`string(100)`), `quantity` (`unsignedSmallInteger`), timestamp, `UNIQUE(user_id, card_id, lender_name)`: un secondo prestito della stessa carta dalla stessa persona somma la quantità. Modello `CardLoan`.

## Calcolo (`DeckGapCalculator`)
Terza fonte di copie dopo vere e proxy, stessa regola del piano 21 (le copie impegnate da altri mazzi montati si sottraggono nell'ordine vere → proxy → prestiti). Il risultato aggiunge la chiave `loaned` (copie coperte da prestiti).

## Interfaccia
- `POST /prestiti` (`loans.store`): `card_id` (solo originale), `lender_name` (obbligatorio, 1–100 caratteri, spazi tolti ai lati), `quantity` (1–65535, default 1). Somma alla riga esistente. Risposta JSON.
- `DELETE /prestiti/{loan}` (`loans.destroy`): "restituita", elimina la riga; 403 se la riga è di un altro utente.
- Sulle righe di "Mancanti" e "Impegnate altrove" il pulsante "Prestito" apre un piccolo riquadro con il nome (suggerimenti dai nomi già usati nei prestiti attivi dell'utente) e la quantità.
- Tessera "Prestiti" nel riepilogo; modalità "presenti": sezione "Coperte da prestiti" con, sotto ogni carta, le righe `nome ×quantità` con il pulsante "Restituita".

## Step
1. Migration, modello `CardLoan`, `User::cardLoans()`.
2. `DeckGapCalculator` con la terza fonte.
3. `CardLoanController` (`store`, `destroy`) e rotte.
4. `DeckController::gap`: `loaned`, righe di prestito e nomi suggeriti.
5. Vista: pulsante in `gap-actions`, tessera, sezione.
6. Test: `tests/Feature/Loans/CardLoanTest.php` (creazione, somma sulla stessa persona, nome obbligatorio/troppo lungo, solo originali, ospiti, restituzione, 403 sulla riga altrui) e casi in `DeckGapCalculatorTest` (il prestito copre le mancanti, ordine di consumo, impegnato da mazzi montati, altro utente).
7. README, `todo.md`, rinomina in `implementationPlan-V-22-prestitiCarte.md`.

## Fuori piano
Pulsante "restituisci tutto a {nome}" (utile a fine torneo; oggi si restituisce riga per riga).
