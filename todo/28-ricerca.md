# 28 — Ricerca

Piano: [`implementationPlan-V-28-ricerca.md`](../implementationPlan-V-28-ricerca.md)

[← Torna al todo generale](../todo.md)

## 28 — Ricerca ✅ (`implementationPlan-V-28-ricerca.md`, codice applicato il 2026-12-15; suite in cloud sul branch `sviluppo`: 339 passati, 1 saltato)
- [x] 28.1 `CardSearch`: `testo`, `rarita`, `arene`, nome anche nel sottotitolo, opzioni `rarities` e `arenas`
- [x] 28.2 `<x-cards-filter>`: campo "Testo della carta" e badge Rarità e Arena (visibili in `/carte`, `/collezione` e nell'editor mazzi)
- [x] 28.3 Ricerca dell'editor mazzi: validazione di `testo`, `rarita.*`, `arene.*` (l'API `/api/cards/search` non valida a mano, prende i nuovi filtri da `FILTER_KEYS`)
- [x] 28.4 `Deck::latestVersions()` e `Deck::visibleTo()`
- [x] 28.5 Lista `/mazzi` con `cerca`, `leader`, `formato`, `miei`
- [x] 28.6 Test: `CardSearchTest`, `DeckPagesTest`, nuovo `DeckListFilterTest`
- [x] 28.7 README (filtri, limite sull'HTML, filtri lista mazzi, parametri API)
- [x] A mano: filtro testo + rarità + arena su `/carte`, gli stessi campi nell'editor mazzi e in `/collezione`, filtri della lista mazzi da telefono
