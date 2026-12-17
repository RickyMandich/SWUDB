# 30 — Probabilità di pescata

Piano: [`implementationPlan-V-30-probabilitaPescata.md`](../implementationPlan-V-30-probabilitaPescata.md)

[← Torna al todo generale](../todo.md)

## 30 — Probabilità di pescata ✅ (`implementationPlan-V-30-probabilitaPescata.md`, codice applicato il 2026-12-15; vedi la suite del branch `sviluppo` per l'esito)
- [x] 30.1 `App\Services\DrawProbability` (`cardsSeen`, `atLeast`, `expected`)
- [x] 30.2 `DeckController::draws` e rotta `decks.draws` (prima di `decks.show`)
- [x] 30.3 Vista `decks/draws.blade.php` e link in `decks/show` e `decks/edit`
- [x] 30.4 Test `DrawProbabilityTest` e `DeckDrawsTest`
- [x] 30.5 README
- [x] A mano: confrontare 2–3 numeri con un calcolatore ipergeometrico esterno e verificare sul regolamento ufficiale mano iniziale (6) e carte pescate per turno (2)
- Nel backlog resta "Statistica probabilità ipergeometrica nelle statistiche mazzo": questa pagina la copre, da togliere dal backlog se ti basta
