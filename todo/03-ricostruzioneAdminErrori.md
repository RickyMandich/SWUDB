# 03 — Admin errori

Piano: [`implementationPlan-V-03-ricostruzioneAdminErrori.md`](../implementationPlan-V-03-ricostruzioneAdminErrori.md)

[← Torna al todo generale](../todo.md)

## 03 — Admin errori (Fase 5) `implementationPlan-V-03-ricostruzioneAdminErrori.md` (file già rinominato con `V-`; 5.5.6–5.5.8 erano rimasti aperti e sono stati chiusi dal piano 12 il 2026-10-27, restano tracciati qui sotto)
- [x] 5.1 Migration e modello `SystemError`
- [x] 5.2 Permesso `system.manage-errors`
- [x] 5.3.1 Controller (`resolved_at` valorizzato solo se risolto, ignorato resta NULL)
- [x] 5.3.2 Rotte (`bulk` registrata prima di `{systemError}`)
- [x] 5.3.3 Vista lista (funzionante ma grezza)
- [x] 5.3.4 Vista dettaglio (esiste in versione grezza: da rifare con 5.4.10)
- [x] 5.4.4 Link a `errors.show`
- [x] 5.4.7 Voci di navigazione responsive
- [X] 5.4.1 Rinominare `flash-massage` → `flash-message`, sistemarne lo stile, aggiungere `status_level` dove manca
- [X] 5.4.2 Titoli nello slot `header`
- [X] 5.4.3 Bug `$error->stack` (colonna inesistente)
- [X] 5.4.5 Componente `<x-badge>` + `SystemError::statusColor()`
- [X] 5.4.6 Pulsanti (`<x-primary-button>` in `admin/users/edit`)
- [X] 5.4.8 Bug variabile `$errors` sovrascritta + rifacimento vista lista (incorpora 5.4.9 e 5.4.11)
- [X] 5.4.9 Paginazione nella lista errori
- [X] 5.4.10 Rifare la vista dettaglio
- [X] 5.4.11 Pulsanti di stato contestuali
- [X] 5.4.12 Tabelle e stile di `admin/users/*` (+ `<x-input-error>`)
- [X] 5.4.13 Evitare l'auto-lockout in `UserManagementController::update`
- [X] 5.5.1 Bug `context['error']` mancante nell'email admin (il template ora legge `context['error_message']`)
- [X] 5.5.2 Salvare `$e->getMessage()` nel `context`, non l'oggetto eccezione (chiavi `error_message`, `error_line`, `error_code`, `error_file`, `raw`)
- [X] 5.5.3 Decisione chiusa: Opzione (a) — carte già presenti non salvate come SystemError, ma contate a parte (`$existingCards` passata a `processCard()`, conteggio nel messaggio Telegram finale)
- [X] 5.5.4 Test del rendering di `AdminScanReportEmail`
- [X] 5.5.5 Mail admin con `SystemError` invece di `Throwable`: `$errors` passata a `processCard()` e `downloadImages()` e popolata con i `SystemError`; un lato assente nell'API è solo loggato (`Log::debug`), un `SystemError` nasce solo se l'URL c'è e il download fallisce
- [x] 5.5.6 (chiuso il 2026-10-27: suite a 122 passati, nessun fallito) Storico: suite rilanciata il 2026-10-26: i 4 test del job sono ancora rossi (identici il 2026-10-23) (3× `RoleDoesNotExist` per `admin`, 1× mail `AdminScanReportEmail` accodata quando non doveva), stesse cause di 5.5.8; `ExampleTest` ora passa. Storico, suite del 2026-10-04 (da host): 29 passati, 5 falliti. I tre test del job 'crea', 'pagina', 'dati malformati' cadono per `RoleDoesNotExist` (admin) e 'carta già presente' per la mail accodata (tutti per le cause in 5.5.8); `ExampleTest` di Breeze si aspettava 200 su `/` (che fa redirect a `/dashboard`): già riscritto con `assertRedirect('/dashboard')` (verificato sul codice il 2026-10-19). Resta da rilanciare la suite e annotare l'esito
- [x] 5.5.7 (chiuso, verificato sul codice il 2026-10-27: il `SystemError` di `downloadImages()` ha `source_url` e `side` nel `context`; il downloader fa solo `Log::warning` con `cid`, non il modello) Storico: doppio `SystemError` sul download immagine fallito (lo crea `CardImageDownloader::download()` e poi `downloadImages()`; solo il secondo finisce nel report admin): metà fatta (verificato il 2026-10-19): il downloader ora fa solo `Log::warning`; resta da arricchire il `context` del `SystemError` creato da `downloadImages()` con `source_url` e `side` (oggi ha solo `error_message`)
- [x] 5.5.8 (applicato dal piano 12, Step 3 e 6.1, e verificato sul codice e dalla suite il 2026-10-27: `whereHas` al posto di `User::role('admin')`, `publishedAt` tollerante, nessun payload nel log; storico: assorbito da `implementationPlan-12-importCartePerPagina.md`) Cause dei test del job falliti (riletto sul codice il 2026-10-19: (1), (2) e (3) risultano ancora tutte presenti nel job; `sendNotifications()` usa ancora `User::role('admin')`, `Carbon::parse($cardData['publishedAt'])` non è tollerante, il `Log::warning` in `handle()` scrive ancora `raw` e l'eccezione): (1) il fixture `api-example-result.json` non ha `publishedAt` al primo livello di `attributes` mentre il job lo chiede nei `fields` → `Undefined array key "publishedAt"` su ogni carta (riga ~174): aggiungerlo in `fakeCardEntry()` e rendere il job tollerante, `release_date` è nullable; (2) `sendNotifications()` usa `User::role('admin')`, che lancia `RoleDoesNotExist` se il ruolo non c'è: usare `User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))`; (3) il `Log::warning` in `handle()` scrive l'intero payload e lo stack trace, già nel `SystemError`: loggare solo `cardUid` e messaggio
> Nota: i test si lanciano da host (`composer test`), non nel container: l'immagine usa `composer install --no-dev`; su Windows non usare `:` nel nome del file di log (crea un alternate data stream e il file resta vuoto): rinominare/eliminare `test_2026-10-04_09` nella radice
