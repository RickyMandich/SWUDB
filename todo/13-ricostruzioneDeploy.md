# 13 — Messa in produzione

Piano: [`implementationPlan-V-13-ricostruzioneDeploy.md`](../implementationPlan-V-13-ricostruzioneDeploy.md)

[← Torna al todo generale](../todo.md)

## 13 — Messa in produzione, scambio degli ambienti (Fase 13) ✅ `implementationPlan-V-13-ricostruzioneDeploy.md` (cutover del 2026-11-25, chiuso il 2026-12-10)
- [x] 13.1 Host parametrico: `SITE_HOST` nel `.env` della VM e nel compose, `server_name _;` in nginx, `.env.example` (2026-11-24: 13.1.2–13.1.4 applicati nella repo, compose, nginx e `.env.example`, **non ancora pushati**; restano 13.1.1 sul `.env` della VM, da fare prima del push, e la verifica 13.1.5)
- [x] 13.2 Rilevamento sulla VM (conferma dei nomi letti dalla repo `PROJECT/SWUDB`: router `SWUDB`, subnet 172.23.0.0/24, DB `my_swudb`, nessun worker; cron sul vecchio sito; `TELEGRAM_MESSAGE_PREFIX` diverso nei due `.env`; DNS di `unlimiteddb-old`)
- [x] 13.3 Backup (dump dei due database, `.env`, storage del vecchio sito)
- [x] 13.4 Reset pulito del nuovo sito (deciso il 2026-10-21): `migrate:fresh --seed --force`, immagini cancellate, reimport completo con `cards:scan`, verifiche e **espansioni da confermare a mano** da `/admin/espansioni` (senza `confirmed` nessun mazzo Premier è valido); prerequisiti: `SEED_ADMIN_*` nel `.env` della VM e `implementationPlan-V-12-importCartePerPagina.md` applicato e provato (fatto il 2026-10-27); il reimport comprende anche le varianti (piano 14): attese 10.801 carte (3278 originali e 7523 varianti), circa 109 pagine in due fasi (memoria esaurita dopo ~180 pagine, 2026-10-18). Utenti e mazzi del vecchio sito **non** migrati (eventuali utenti a mano in futuro)
- [x] 13.5 Cutover: vecchio su `unlimiteddb-old` → nuovo su `unlimiteddb` → webhook Telegram. La Action del branch `laravel` resta attiva per scelta: quel branch punta già a `unlimiteddb-old`
- [x] 13.6 Verifica post-cutover (confermata dall'utente il 2026-12-10)
- 13.7 Rollback: non servito (procedura nel piano)
- 13.8 Dismissione del vecchio sito: per ora resta su `unlimiteddb-old` per legacy (2026-12-10), nel backlog
- [x] 13.9 README, `todo.md`, indice e rinomina del piano (2026-12-10)
