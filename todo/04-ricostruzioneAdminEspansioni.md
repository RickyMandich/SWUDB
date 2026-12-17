# 04 — Admin espansioni

Piano: [`implementationPlan-V-04-ricostruzioneAdminEspansioni.md`](../implementationPlan-V-04-ricostruzioneAdminEspansioni.md)

[← Torna al todo generale](../todo.md)

## 04 — Admin espansioni (Fase 6) `implementationPlan-V-04-ricostruzioneAdminEspansioni.md`
- [x] 6.1 Permesso `expansions.manage` (seeder + `db:seed --class=PermissionSeeder`)
- [x] 6.2.1 Cast `legal_date`/`confirmed` su `Expansion`
- [x] 6.2.2 `ExpansionController` (unica differenza dal piano: `index` ordina per `rotation` e `legal_date` decrescenti, non per codice)
- [x] 6.2.3 Rotte `/admin/espansioni`
- [x] 6.2.4 Vista `admin/expansions/index` (con `<x-input-error>` sotto la tabella per gli errori di validazione)
- [x] 6.3 Voce di navigazione (desktop e responsive; nel blocco responsive sta dopo "Log viewer" e non subito dopo "Gestione errori", solo estetico)
- [X] 6.4 Verifica manuale con utente admin (cambio `rotation` con flash verde "Espansione XXX aggiornata."; gruppo inesistente → errore di validazione ora visibile sotto la tabella). Piano già rinominato in `V-`
