# Piano 30 — Probabilità di pescata

## Analisi (in parole semplici)

Per ogni mazzo si vuole sapere quanto è probabile avere una certa carta in mano alla partenza e nei turni
successivi. È un calcolo (distribuzione ipergeometrica: pescare senza reinserimento), non una simulazione: dà
numeri esatti e istantanei.

**Ipotesi di regolamento da verificare** prima di fidarsi dei numeri: mano iniziale di 6 carte, 2 carte pescate a ogni
turno dopo il primo, mazzo = solo le carte del mazzo (leader e base esclusi). Il mulligan non è calcolato. Valori
e ipotesi stanno in costanti del servizio e sono modificabili dalla pagina (`mano` e `pesca`), e la pagina li
dichiara in chiaro.

## Passi

### 1. Servizio `app/Services/DrawProbability.php`
- Costanti `OPENING_HAND = 6` e `DRAW_PER_TURN = 2`.
- `cardsSeen(int $turn, int $hand, int $perTurn): int` = `hand + perTurn × (turn − 1)` (limitato alla dimensione del mazzo).
- `atLeast(int $deckSize, int $copies, int $seen, int $min = 1): float`: `1 − Σ_{k<min} C(K,k)·C(N−K,seen−k) / C(N,seen)`,
  con i coefficienti calcolati a prodotto in `float` (con N = 50 non servono librerie).
- `expected(int $deckSize, int $copies, int $seen): float` = `seen × K / N`.

### 2. `DeckController::draws` e rotta
- Rotta `GET /mazzo/{username}/{deckname}/pescate/{version?}` (`decks.draws`, `whereNumber('version')`), **registrata prima** della rotta generica `decks.show`, come `esporta` e `statistiche`. Stessi permessi di `decks.show` (`Gate::authorize('view')`).
- Validare `mano` (intero 1–10, default 6) e `pesca` (intero 0–5, default 2).
- Mazzo = carte escluse leader e base, con le copie. Dimensione N.
- Per ogni carta: probabilità di averne almeno una in mano iniziale e ai turni 2, 3, 4 e 6.
- Riepilogo: almeno una carta di costo ≤ 2 nella mano iniziale; almeno due carte di costo ≤ 3; almeno due unità;
  numero atteso di carte per tipo in mano.

### 3. Vista `decks/draws.blade.php`
- Riquadro "Ipotesi" (dimensione del mazzo, mano, carte per turno, "il mulligan non è calcolato") con i due campi modificabili e "Ricalcola".
- Tabella per carta: nome, copie, mano iniziale, turno 2, 3, 4, 6 (percentuali, una cifra decimale).
- Riquadro riepilogo.
- Mazzo con meno di 10 carte: avviso "mazzo troppo piccolo per un calcolo utile".
- Link "Probabilità di pescata" nell'header di `decks/show` e accanto agli altri pulsanti di `decks/edit`.

### 4. Test
- `tests/Feature/Services/DrawProbabilityTest.php`, valori esatti: N=50, K=1, 6 carte → 0,12; K=2 almeno 2 → 6·5/(50·49) ≈ 0,01224; K=0 → 0; K=50 → 1; carte viste maggiori del mazzo → 1; `expected`.
- `tests/Feature/Decks/DeckDrawsTest.php`: pagina ok per mazzo pubblico, vietata per un privato altrui, leader e base fuori dal conteggio, parametri fuori limite rifiutati, mazzo vuoto senza errori.

### 5. Chiusura
Suite completa, README (pagina e ipotesi), `todo.md`, rinomina in `implementationPlan-V-30-probabilitaPescata.md`.

## Da provare a mano
Confrontare 2–3 numeri con un calcolatore ipergeometrico esterno e verificare le ipotesi sul regolamento ufficiale.
