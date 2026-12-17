# 12 — Import carte per pagina

Piano: [`implementationPlan-V-12-importCartePerPagina.md`](../implementationPlan-V-12-importCartePerPagina.md)

[← Torna al todo generale](../todo.md)

## 12 — Import carte per pagina (prerequisito di 13.4) ✅ `implementationPlan-V-12-importCartePerPagina.md` (completato il 2026-10-27) (ex piano trasversale `importCartePerPagina`, numerato 12 il 2026-10-26; step da 0 a 8, senza "Fase")
- [x] Step 1 (verificato sul codice il 2026-10-27) `NewCardsEmail` e `AdminScanReportEmail` con `$total` opzionale, template con "…e altre N" (con riga vuota prima del testo)
- [x] Step 2 (verificato il 2026-10-27; scostamento: il messaggio è sempre "Cards scan queued from page N.", anche per la pagina 1) `cards:scan --page=N`
- [x] Step 3 (verificato il 2026-10-27; scostamenti in coda a questa sezione) `ImportCardsFromSwuApiJob` riscritto: un job per pagina, stato in cache, carte nuove ed errori ricavati dal DB (`created_at`), lock, `failed()`, `publishedAt` tollerante, `whereHas` al posto di `User::role('admin')`, `SystemError` del download con `source_url` e `side`
- [x] Step 4 (verificato il 2026-10-27) `CardImageDownloader` con timeout e retry
- [x] Step 5 (chiuso il 2026-10-27: `DB_QUEUE_RETRY_AFTER=300` aggiunto a `.env.example`, `.env` locale e VM a posto per dichiarazione dell'utente) `worker.conf` (`--memory=100 --timeout=240`), stesso comando nel worker di `docker-compose.dev.yml` (5.1bis), `DB_QUEUE_RETRY_AFTER=300` (`.env.example`, `.env` locale e della VM), `LOG_LEVEL=info` per l'import
- [x] Step 6 (verificato il 2026-10-27: suite a 122 passati) test Pest (fixture con `publishedAt`, 7 test nuovi)
- [x] Scostamenti del codice dal piano (2026-10-27): (a) `PAGE_SIZE` è 100 invece di 40, **voluto dall'utente**; (b) il filtro `filters[variantOf][id][$null]` è stato rimesso attivo dall'utente (verificato sul codice: le varianti restano escluse, come da piano); (c) il log per carta riporta `{$card->id}` invece di espansione e numero (innocuo)
- [x] Commenti del job aggiornati a `PAGE_SIZE` = 100 (docblock di classe e commento sopra `$tries`; i commenti contano come documentazione, la logica non è stata toccata)
- [x] Step 7 verifica con un import completo in locale (`memoria_picco_mb` piatto, una sola mail con elenco di 100 carte; prova della ripresa). Evidenza nel log del 2026-10-27: scan `93953789-…` terminato alle 23:05:25, 32 pagine, **3135 carte elaborate, 3135 nuove, 0 problemi**, picco di memoria 80 MB all'ultima pagina (sotto il limite `--memory=100` del worker). Mail con l'elenco delle carte e ripresa con `--page=N` provate dall'utente (2026-10-27)
- [x] Step 8 README, `todo.md`, indice e rinomina in `implementationPlan-V-12-importCartePerPagina.md` (2026-10-27); chiude 5.5.6–5.5.8 del piano 03
