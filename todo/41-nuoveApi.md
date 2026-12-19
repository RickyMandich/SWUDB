# Passaggio alle nuove API

Piano: [`implementationPlan-V-41-nuoveApi.md`](../implementationPlan-V-41-nuoveApi.md) · Analisi: [`analisi-migrazioneNuoveApi.md`](../analisi-migrazioneNuoveApi.md)

[← Torna al todo generale](../todo.md)

## Passaggio alle nuove API `implementationPlan-V-41-nuoveApi.md`
- [ ] 41.0 Prove `curl` sull'API reale: `limit` massimo, pagina oltre l'ultima, ordine stabile (a mano)
- [x] 41.1 `SwuCardMapper`
- [x] 41.2 Migration `swu_id` e `Card::$fillable`
- [x] 41.3 Config `services.swu.*` e `.env.example`
- [x] 41.4 Job di import sulla nuova API (filtro `all` e divisione locale per `printingType`: gli altri valori danno 0 carte)
- [x] 41.5 Fixture e test (mapper e job); suite intera verde (455 test)
- [x] 41.6 README, todo
- [x] 41.5b Primo scan reale (2026-12-19): 5177 errori `variant_code` troppo corto (10 caratteri) → migration a 50; contatore "cambiate" gonfiato da differenze di formato (null/'' e `<p></p>`) → normalizzato
- [ ] 41.7 Primo scan su una copia del DB reale e query di verifica (a mano)
