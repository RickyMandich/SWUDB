# 31 — Confronto tra mazzi e versioni

Piano: [`implementationPlan-V-31-confrontoMazzi.md`](../implementationPlan-V-31-confrontoMazzi.md)

[← Torna al todo generale](../todo.md)

## 31 — Confronto tra mazzi e tra versioni ✅ (`implementationPlan-V-31-confrontoMazzi.md`, codice applicato il 2026-12-15; vedi la suite del branch `sviluppo` per l'esito)
- [x] 31.1 `App\Services\DeckComparer`
- [x] 31.2 `DeckController::compare` e rotta `decks.compare` (404 per id inesistente, 403 per privato altrui)
- [x] 31.3 Vista `decks/compare.blade.php` (riepilogo, solo A/B, quantità diverse, "In comune" richiudibile, curve a barre CSS)
- [x] 31.4 Punti d'ingresso: `decks/versions`, `decks/show`, `decks/index`
- [x] 31.5 Test `DeckComparerTest` e `DeckCompareTest`
- [x] 31.6 README
- [x] A mano: confrontare due mazzi tuoi e due versioni dello stesso mazzo da telefono
