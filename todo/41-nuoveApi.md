# 41 — Passaggio alle nuove API

Piano: [`implementationPlan-41-nuoveApi.md`](../implementationPlan-41-nuoveApi.md) · Analisi: [`analisi-migrazioneNuoveApi.md`](../analisi-migrazioneNuoveApi.md)

[← Torna al todo generale](../todo.md)

## 41 — Passaggio alle nuove API 🔧 in corso (analisi e piano scritti il 2026-12-18)
- [x] Analisi (`analisi-migrazioneNuoveApi.md`) e piano scritti
- [ ] Step 0 prove `curl` sul PC (limit massimo, pagina oltre l'ultima)
- [ ] Step 1 migration `cards.swu_id`
- [ ] Step 2 `Card::$fillable` e configurazione (`SWU_API_URL`, `SWU_PAGE_LIMIT`, `SWU_SORT`)
- [ ] Step 3 `SwuCardMapper`
- [ ] Step 4 `ImportCardsFromSwuApiJob` sulla nuova API
- [ ] Step 5 test e fixture
- [ ] Step 6 README e `todo.md`
- [ ] Step 7 verifiche: `composer test`, primo scan su copia locale del database, query di controllo
- [ ] Step 8 piano rinominato in `implementationPlan-V-41-nuoveApi.md`
