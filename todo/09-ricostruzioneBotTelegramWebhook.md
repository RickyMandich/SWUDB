# 09 — Bot Telegram, webhook

Piano: [`implementationPlan-V-09-ricostruzioneBotTelegramWebhook.md`](../implementationPlan-V-09-ricostruzioneBotTelegramWebhook.md)

[← Torna al todo generale](../todo.md)

## 09 — Bot Telegram, webhook (Fase 9b) ✅ `implementationPlan-V-09-ricostruzioneBotTelegramWebhook.md`
- [x] 9.3 Controller, rotta, esenzione CSRF in `bootstrap/app.php`, registrazione webhook via curl (applicato e verificato sul codice il 2026-10-18; `setWebhook` ha risposto ok). Nota: `routes/web.php` richiede `use App\Http\Controllers\TelegramController;`, che lo snippet del piano non riportava (aggiunto dall'utente)
- [x] 9.6 `NotifyAdminJob` (creato; nessun codice lo mette ancora in coda)
- [x] 9.7 Test Pest di `TelegramController` (secret errato/assente → 403, `/scan` da chat non admin, `/search`) con `Http::fake` (piano 17, Step 4, 2026-12-10)
