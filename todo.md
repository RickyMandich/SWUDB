# rebuild unlimitedDB

> Qui stanno solo le voci generiche. L'avanzamento di ogni implementation plan è in un file dedicato nella cartella `todo/` (indice sotto); indice e ordine dei piani in [`implementationPlan-V-ricostruzioneUnlimitedDB.md`](implementationPlan-V-ricostruzioneUnlimitedDB.md).
> Nuovo piano: creare `todo/NN-nome.md` con gli stessi numeri di step e aggiungere la riga all'indice. A piano finito: spuntare lì, segnare lo stato qui e rinominare il piano in `implementationPlan-V-NN-...md`.

## Piani di implementazione

| N. | Avanzamento | Stato |
|---|---|---|
| 00 | [Fondamenta](todo/00-ricostruzioneFondamenta.md) | ✅ chiuso |
| 01 | [TelegramService](todo/01-ricostruzioneTelegramService.md) | ✅ chiuso |
| 02 | [Allineamento schema, modelli e test](todo/02-ricostruzioneAllineamentoSchema.md) | ✅ chiuso |
| 03 | [Admin errori](todo/03-ricostruzioneAdminErrori.md) | ✅ chiuso |
| 04 | [Admin espansioni](todo/04-ricostruzioneAdminEspansioni.md) | ✅ chiuso |
| 05 | [Catalogo pubblico e UI](todo/05-ricostruzioneCatalogoPubblico.md) | ✅ chiuso |
| 06 | [Mazzi, dominio](todo/06-ricostruzioneMazziDominio.md) | ✅ chiuso |
| 07 | [Mazzi, pagine](todo/07-ricostruzioneMazziPagine.md) | ✅ chiuso |
| 08 | [Collezione](todo/08-ricostruzioneCollezione.md) | ✅ chiuso |
| 09 | [Bot Telegram, webhook](todo/09-ricostruzioneBotTelegramWebhook.md) | ✅ chiuso |
| 10 | [API pubblica](todo/10-ricostruzioneApiPubblica.md) | ✅ chiuso |
| 11 | [Build su GitHub Actions](todo/11-githubActionBuildGhcr.md) | ✅ chiuso |
| 12 | [Import carte per pagina](todo/12-importCartePerPagina.md) | ✅ chiuso |
| 13 | [Messa in produzione](todo/13-ricostruzioneDeploy.md) | ✅ chiuso |
| 14 | [Varianti delle carte](todo/14-variantiCarte.md) | ✅ chiuso |
| 15 | [Una sola catena di job di import](todo/15-fixCatenaDoppiaImport.md) | ✅ chiuso |
| 16 | [Menu e pagina mazzi](todo/16-menuEPaginaMazzi.md) | ✅ chiuso |
| 17 | [Ricerca del bot ad album](todo/17-botRicercaAlbum.md) | ✅ chiuso |
| 18 | [Test mancanti e verifiche](todo/18-testEVerifiche.md) | ✅ chiuso |
| 19 | [Test nella pipeline](todo/19-ciTestNellaPipeline.md) | ✅ chiuso |
| 20 | [Acquisti dalle carte mancanti](todo/20-acquistiDaMazzo.md) | ✅ chiuso |
| 21 | [Proxy](todo/21-proxyMazzi.md) | ✅ chiuso |
| 22 | [Prestiti di carte](todo/22-prestitiCarte.md) | ✅ chiuso |
| 23 | [Lista mancanti, vista "Tutte", prestiti per mazzo](todo/23-listaMancantiEPrestiti.md) | ✅ chiuso |
| 24 | [Le proxy non coprono le mancanti](todo/24-proxyNonContano.md) | ✅ chiuso |
| 25 | [Refactor gestione utenti](todo/25-gestioneUtenti.md) | ✅ chiuso |
| 26 | [Correzioni urgenti ai mazzi](todo/26-correzioniMazzi.md) | ✅ chiuso |
| 27 | [Prima impressione](todo/27-primaImpressione.md) | ✅ chiuso |
| 28 | [Ricerca](todo/28-ricerca.md) | ✅ chiuso |
| 29 | [In quali mazzi è usata una carta](todo/29-cartaUsataNeiMazzi.md) | ✅ chiuso |
| 30 | [Probabilità di pescata](todo/30-probabilitaPescata.md) | ✅ chiuso |
| 31 | [Confronto tra mazzi e versioni](todo/31-confrontoMazzi.md) | ✅ chiuso |
| 32 | [Lista desideri](todo/32-listaDesideri.md) | ✅ chiuso |
| 33 | [Completamento dei set](todo/33-completamentoSet.md) | ✅ chiuso |
| 34 | [Basi della lista desideri](todo/34-basiWishlist.md) | ✅ chiuso |
| 35 | [Desideri dalla collezione](todo/35-wishlistDaCollezione.md) | ✅ chiuso |
| 36 | [Mancanti di un mazzo nei desideri](todo/36-wishlistDaMazzo.md) | ✅ chiuso |
| 37 | [Completa la collezione](todo/37-completaCollezione.md) | ✅ chiuso |
| 38 | [Carte nuove nei desideri](todo/38-carteNuoveInWishlist.md) | ✅ chiuso |
| 39 | [Tag dei mazzi](todo/39-tagMazzi.md) | 🔧 in corso |
| 40 | [Condivisione dei mazzi](todo/40-condivisioneMazzi.md) | 🔧 in corso |
| 41 | [Passaggio alle nuove API](todo/41-nuoveApi.md) | 🔧 in corso |
| 42 | [Scan veloce](todo/42-scanVeloce.md) | 🔧 in corso |
| 43 | [Variante in primo piano](todo/43-variantiInPrimoPiano.md) | 🔧 in corso |
| 44 | [Footer legale e font in locale](todo/44-footerLegale.md) | 🔧 in corso |
| 45 | [Ristampe e footer in fondo](todo/45-ristampe.md) | 🔧 in corso |
| 46 | [Miniature delle immagini](todo/46-miniatureImmagini.md) | codice fatto, da verificare dopo il deploy |
| 47 | [Layout nelle pagine di errore](todo/47-pagineErroreLayout.md) | codice fatto, da verificare dopo il deploy |
| 48 | [Avanzamento delle miniature](todo/48-avanzamentoMiniature.md) | codice fatto, da verificare dopo il deploy |
| 49 | [Mazzi aggiornabili da link](todo/49-mazziAggiornabili.md) | codice fatto, da verificare dopo il deploy |
| 50 | [Sideboard nei mazzi](todo/50-sideboard.md) | codice fatto, da verificare dopo il deploy |
| 52 | [Ordine per rotazione o espansione](todo/52-ordineRotazione.md) | codice fatto, da verificare dopo il deploy |
| 53 | [PDF delle proxy e token personali](todo/53-stampaProxy.md) | codice fatto, da verificare dopo il deploy |
| 54 | [Prezzi Cardmarket](todo/54-prezziCardmarket.md) | codice fatto, da verificare dopo il deploy |
| — | [Dark mode UI](todo/darkModeUi.md) | ✅ chiuso |

## Modifiche piccole (senza piano)
- [x] Rotazioni Premier (2026-12-31): una nuova rotazione fa uscire la più vecchia solo quando esce il suo primo set principale; le anteprime restano utilizzabili. In admin la `legal_date` ora si salva davvero (il datepicker non era collegato al form). Test e README aggiornati
- [ ] Da controllare dopo il deploy: in `/admin/espansioni` i set principali hanno "Espansione principale del Gruppo" e la `legal_date` di uscita ufficiale
- [x] Carte mancanti (2026-12-30): "Comprate tutte" per aggiungere in un colpo le copie in collezione; nel PDF proxy si sceglie il numero di copie di ogni carta fuori dai filtri
- [x] PDF delle proxy (2026-12-30): di default solo Rara, Leggendaria e Speciale; "Aggiungi singole carte" per quelle fuori dai filtri
- [x] Ordine delle liste di carte (2026-12-29): le relazioni del mazzo usano l'ordine di default; tolti i riordinamenti per costo e nome in pagina mazzo, sideboard, probabilità di pescata, export TXT/JSON e confronto; nell'editor aggiunta la `legal_date` dell'espansione come nel catalogo; test in `tests/Feature/Decks/DeckCardOrderTest.php`, README aggiornato
- [ ] Da provare a mano dopo il deploy: pagina di un mazzo con carte di aspetti diversi, sideboard ed editor (aggiunta di una carta)
- [x] Import mazzi (2026-12-24): col nome lasciato vuoto si usa quello del mazzo importato (con `(2)`, `(3)`... se già usato); test e README aggiornati
- [ ] Da provare a mano dopo il deploy: import da un link di swudb.com senza scrivere il nome
- [ ] Da decidere: nelle ristampe il riconoscimento è per nome e statistiche; se sbaglia qualcosa, salvare in import il legame tra le stampe della stessa carta
- [x] Filtro per espansione (2026-12-22): filtrando per un set di sole promo non si hanno più 0 risultati; test in `tests/Feature/Cards/ExpansionFilterTest.php`, README aggiornato
- [ ] Da provare a mano dopo il deploy: un set di sole promo in `/carte`, in `/collezione` e nell'editor mazzi

- [ ] Collegamento degli account per rimandare le modifiche al mazzo originale: possibile solo se un sito importabile offre API di modifica (nessuno al 2026-12-23)

## Documentazione e infrastruttura trasversale
- [x] GitHub Action `.github/workflows/test.yml` (2026-12-15): esegue solo la suite Pest a ogni push sui branch `new-*` (convenzione del progetto; `spring`, `laravel` e `php` sono altri progetti; `new` ha già il job `test` nel workflow di deploy); `concurrency` per branch con annullamento del giro precedente; README (sezione "Test") aggiornato. Da verificare: il primo push su `new-sviluppo` fa partire il workflow
- [x] Fix `403 invalid signature` sul link di verifica email in produzione: `trustProxies(at: '*')` in `bootstrap/app.php` (Traefik → nginx → php-fpm), README aggiornato (2026-12-11). Da verificare sulla VM dopo il prossimo deploy: nuova mail di verifica con link `https://` e click ok
- [x] README.md sostituito con la documentazione reale del progetto
- [x] README riallineato al codice e ai piani numerati (stato reale, icone, mail, vista dettaglio errore)
- [x] README e `todo.md` riallineati al codice dopo la chiusura dello Step 10.1 del piano 05 (2026-10-08)
- [x] README e `todo.md` riallineati al codice dopo lo Step 10.4 del piano 05 (2026-10-09)
- [x] README e `todo.md` riallineati al codice dopo gli Step 7.1–7.5 del piano 06 (2026-10-09)
- [x] README e `todo.md` riallineati al codice reale del piano 07 (Step 7.6.0–7.6.3 già applicati, bug trovati e step 7.6.5–7.9 aggiunti al piano) (2026-10-11)
- [x] README, `todo.md` e indice dei piani (`implementationPlan-ricostruzioneUnlimitedDB.md`) riallineati al codice dopo la chiusura dei piani fino al 09 (riletti routes, controller, viste, servizi e test il 2026-10-19). Il README ora descrive export/import dei mazzi, copertina `<x-deck-cover>`, copia di un mazzo, rotte e test reali
- [x] README e `todo.md` riallineati al codice dopo l'applicazione del piano 10 (API pubblica, riletti `routes/api.php`, controller `Api/*` e Resource il 2026-10-19): sezione "API pubblica" nel README, Sanctum nello stack, `personal_access_tokens` nel database
- [x] Piani 11 (build GitHub Actions, script di deploy generico) e 12 (messa in produzione per scambio degli ambienti, dal 2026-10-26 piano 13) riscritti e numerati; indice, README e `todo.md` riallineati (2026-10-21; riletto anche lo stato del piano 10: non chiuso, manca 11.5.8)
- [x] Suite rilanciata il 2026-10-27 alle 19:3x (`test.log`) dopo gli Step 1–4 e 6 del piano 12: **122 passati (388 asserzioni), nessun fallito** (111 + i 4 test del job ora verdi + i 7 test nuovi). Storico: suite rilanciata il 2026-10-27 dopo le rifiniture del catalogo (10.1.5bis, 10.1.6bis, 10.4quinquies): stesso esito, 4 falliti e 111 passati (371 asserzioni), solo `ImportCardsFromSwuApiJobTest`. Suite rilanciata da host il 2026-10-26 (`test.log`) dopo lo Step 11.5.8: **4 falliti, 111 passati (371 asserzioni)**; rilanciata di nuovo alle 23:21 dopo aver tolto il blocco duplicato di `applyDefaultOrder()`: stesso identico esito (il job di import non è stato ancora toccato, ultima modifica 2026-10-18). Restano solo i 4 test di `ImportCardsFromSwuApiJobTest` (ruolo `admin` assente ×3, mail admin accodata ×1: cause 5.5.8, assorbite dal piano importCartePerPagina). Storico: il 2026-10-23 erano 30 falliti e 85 passati, 26 dei quali per `CardBuilder` su SQLite (`near "ORDER"`). Esito annotato nel README (sezione Test). Chiude con il piano importCartePerPagina
- [x] Libreria UI Bladewind (`bladewindui/ui`, `bladewindui/table`) in uso, con i componenti pubblicati in `resources/views/components/bladewind` (la vista `cards/show` usa `<x-bladewind.card>` e `<x-bladewind.description-list>`); il README la riporta nello stack
- [x] Bladewind aggiunto alle convenzioni per le view (indice, sezione "Componenti Bladewind")
- [x] Icone del sito generate dal `Dockerfile` (stage `icon-builder`) a partire da `public/icon-mine.svg` (`docker/icons/generate-icons.sh`, `layouts/favicons.blade.php`, `/favicon.ico` in nginx)
- [x] Verificare la build dell'immagine con lo stage `icon-builder` (`docker compose -f docker-compose.dev.yml up -d --build`) e che `public/build/icons/` contenga i file
- [x] Da ora in poi: il README descrive solo il codice effettivamente implementato (il pianificato va segnalato come "non ancora implementato") e si aggiorna a ogni modifica che cambia setup/struttura/rotte/env/permessi
- [x] `welcome.blade.php` include `layouts/favicons.blade.php` come gli altri layout
- [x] `.dockerignore`: aggiunto `storage/app/public/*` (2026-11-06), così le immagini delle carte non vengono copiate nell'immagine Docker né in dev né in prod (`./storage` è già un volume in `app` e `worker`, il contenuto dell'immagine sarebbe nascosto); compose invariati, README aggiornato (sezione "Immagini delle carte")
- [X] Verificare dopo la prossima build: `docker compose -f docker-compose.dev.yml build app` e `docker run --rm --entrypoint ls unlimiteddb:dev -A /var/www/html/storage/app/public` (la cartella deve essere vuota o assente); in prod la build gira su GitHub Actions dal checkout Git, dove quei file non ci sono comunque
- [x] Upgrade a Tailwind CSS 4: `Dockerfile` aggiornato (via `COPY tailwind.config.js` che non esiste più, stage `composer-deps` separato da `composer-builder`, viste di paginazione Laravel copiate nello stage `node-builder` per il `@source` di `app.css`), `public/build` e `public/hot` in `.dockerignore`; README aggiornato. Compose dev e prod invariati (usano lo stesso `Dockerfile`)
- [x] Verificare la build dopo l'upgrade Tailwind 4: `docker compose -f docker-compose.dev.yml up -d --build` (e poi in prod), controllare che la paginazione di `/carte` e `/admin/errori` sia stilata e che il CSS in `public/build/assets` contenga le classi delle viste

## Debito tecnico trovato il 2026-10-03 (confronto codice/piani, senza piano dedicato)
- [X] `TelegramService`: il prefisso dei messaggi è configurabile (`TELEGRAM_MESSAGE_PREFIX`, default vuoto); impostare `"dev: "` solo negli `.env` di sviluppo/test
- [x] (password cambiata, confermato il 2026-12-10) Seeder admin da variabili d'ambiente: `config/seed.php` e `DatabaseSeeder` ci sono; `SEED_ADMIN_*` e `TELEGRAM_MESSAGE_PREFIX` ora sono in `.env.example` (aggiunti il 2026-11-24; `DB_QUEUE_RETRY_AFTER` il 2026-10-27, la riga `$user->save();` inutile è già sparita); resta solo il cambio della vecchia password se l'utente esiste su un DB raggiungibile da fuori (resta nella cronologia Git)
- [X] `layouts/navigation.blade.php`, blocco responsive: tag di chiusura del link "Log viewer" corretto
- [X] Scheduler in produzione: `schedule:work` come programma di `docker/supervisor/worker.conf` nel container `worker` (da verificare dopo il deploy; in dev volutamente assente, lo scan si lancia a mano)
- [X] `docker-compose.dev.yml`: `DB_PASSWORD=${DB_PASSWORD}` ora in entrambi i servizi `app` e `worker`

## Modifica fuori piano 2026-11-02 — `release_date` = data di inserimento nel sito
- [x] Nuova definizione (decisa dall'utente): `cards.release_date` non è la data di uscita ufficiale (nella source of truth era sbagliata per molti set) ma la data in cui la carta è stata aggiunta al sito, scritta dal job di import a ogni importazione; la data ufficiale resta in `expansions.legal_date`
- [x] README riallineato: sezione "Database" (definizione di `release_date`), "Scansione carte" (punto 6), pagina "Ultime uscite" e rotta `/nuove-uscite` ("inserite" invece di "rilasciate")
- [x] (applicato il 2026-11-15, README aggiornato: `orderBy('cards.release_date')`, `legal_date` dell'espansione DESC, `cards.expansion`, `withDefaultOrder()`) Da applicare nel codice (`sendNotifications()` di `ImportCardsFromSwuApiJob`): ordine delle carte dell'email `NewCardsEmail` per `release_date` asc, poi `legal_date` dell'espansione desc, poi `cards.expansion`, poi `withDefaultOrder()`, così al primo import (tutte le carte con la stessa data) non c'è miscuglio tra espansioni. `emails/md-new-cards.blade.php` resta com'è: `first()->release_date` è ancora la data più bassa. Dopo l'applicazione aggiornare README (Scansione carte, punto 4)
- [x] (verificato il 2026-11-15: `CardController::newReleases` aveva perso la paginazione, `->get()` con `getCollection()`/`total()`/`links()` nella vista, ora `paginate(24)->withQueryString()` e filtro su `release_date`; il job riscriveva `release_date` a ogni scan, ora solo alla creazione con `firstOrNew`; testo della vista aggiornato a "inserite") Da verificare: altri punti che usano `release_date` come "data di uscita" (vista `cards/new-releases`, `CardController::newReleases`, eventuali viste che la mostrano); i nomi in UI ora dovrebbero parlare di inserimento, non di uscita ufficiale

## Bug fix 2026-10-14
- [x] `decks.edit` andava in errore (`array_slice()` su Collection) perché `$traits` del filtro carte sovrascriveva i tratti del mazzo: le statistiche ora espongono `deckTraits` come Collection (controller, partial `statistics`, test di regressione in `DeckStatisticsTest`)

## Fix visivo collezione 2026-10-19
- [x] `collection.index`: i campi delle copie possedute erano coperti dalle carte successive (slot del componente `card` dentro la griglia a 2 colonne e dentro il link); ora `components/card.blade.php` rende lo slot sotto il link, a tutta larghezza (`article` flex-col), solo se non vuoto
- [x] `collection.index`: il bordo giallo (valore negativo/non valido corretto a 0) e rosso (salvataggio fallito) ora sono impostati con `style.borderColor` inline, perché le classi `dark:border-gray-*` dell'input coprivano le utility `border-yellow-500`/`border-red-500`

## Aggiornamento 2026-11-15
- [x] Suite rilanciata da host (`test.log`, 15:41): **134 passati (413 asserzioni), nessun fallito**, identica al run del 2026-10-29
- [x] Regola di progetto `.agent/rules/main.md` tolta dall'utente: l'agente ora può modificare anche il codice; README aggiornato (varianti, collezione senza `variant`, `--phase`, `release_date` solo alla creazione, ordine della mail)
- [x] Modifiche al codice del 2026-11-15: ordine delle carte in `sendNotifications()`; `CardController::newReleases` con `paginate(24)` e filtro su `release_date`; `ImportCardsFromSwuApiJob` scrive `release_date` solo alla creazione della carta (`firstOrNew` + `fill`)
- [x] Suite rilanciata alle 15:52 dopo le modifiche del 2026-11-15: **134 passati (413 asserzioni), nessun fallito** (le modifiche non sono coperte da test nuovi, vedi voce sotto)
- [x] Test Pest scritti il 2026-11-24, eseguiti il 2026-11-26 (144 passati, 1 saltato, 440 asserzioni): `tests/Feature/Cards/NewReleasesTest.php` (`/nuove-uscite`: nessuna carta, `since` di default, filtro, paginazione, varianti incluse, formato errato) e, in `ImportCardsFromSwuApiJobTest`, la `release_date` invariata alla seconda scansione
- [x] Primo import completo in locale (2026-11-15, scan `1cb60ae2`): 9371 carte (3278 originali, 6093 varianti), 1430 problemi, tutti `Duplicate entry '<ESP>-N' for key 'cards_expansion_number_unique'` (TWI 446, SHD 444, SOR 437, SEC 44, SOROP 10, TWIOP 9, SHDOP 8, SHDPQ 5, ...): le varianti hanno lo stesso `(expansion, number)` dell'originale. La decisione del 2026-10-29 di tenere l'unique era sbagliata
- [x] Migration `2026_11_15_171800_replace_unique_expansion_number_with_index_on_cards` (indice normale creato prima, poi `dropUnique`, per la FK su `expansion`) e test 'una variante può avere lo stesso espansione e numero dell'originale' in `CardVariantsTest`; README aggiornato
- [x] Piano 14 Step 6 chiuso il 2026-11-15: migration applicata, 1430 `SystemError` vecchi chiusi, `cards:scan --phase=variants` rilanciato; verifica con tinker: **10801 carte (3278 originali, 7523 varianti), 0 errori aperti**. I valori sono quelli attesi (76 pagine di varianti = 7523; il vecchio "10286" era un dato dell'API non più attuale)
- [x] Piano 14 Step 7: assorbito dal 13.4 (2026-11-24: il piano 13, Step 13.4, ora riporta il totale 10.801 carte, i prerequisiti di disco e `SWU_VARIANT_IMAGES` e la query di verifica originali/varianti)
- [x] Piano 14 Step 8 (2026-11-24): README, `todo.md`, indice aggiornati e piano rinominato in `implementationPlan-V-14-variantiCarte.md`
- [x] Piano 13 (messa in produzione) da 13.1 in poi, dopo il piano 14

## Aggiornamento 2026-11-24
- [x] `.env.example`: aggiunti `SEED_ADMIN_NAME/EMAIL/PASSWORD`, `TELEGRAM_MESSAGE_PREFIX` e, commentata, `SITE_HOST`
- [x] Piano 13, Step 13.1.2–13.1.4 applicati nella repo: label Traefik con `Host(`${SITE_HOST:?...}`)` in `docker-compose.yml` e `server_name _;` in `docker/nginx/default.conf`. **Da pushare solo dopo aver messo `SITE_HOST` nel `.env` della VM (13.1.1)**, altrimenti il compose di produzione non parte
- [x] Piano 14 chiuso (Step 7 assorbito dal 13.4), file rinominato `implementationPlan-V-14-variantiCarte.md`; README e indice dei piani allineati
- [x] Piano 13 aggiornato: totale atteso 10.801 carte, prerequisiti di disco e `SWU_VARIANT_IMAGES`, query di verifica originali/varianti, nota sulle espansioni promo
- [x] Rilanciare la suite dopo i test nuovi del 2026-11-24 e 2026-11-25: fatto il 2026-11-26 da host, 144 passati, 1 saltato (la prova dal vivo di Telegram), nessun fallito
- [x] Piano 13 da 13.1.1 in poi (comandi sulla VM)

## Piccole modifiche 2026-11-25
- [x] Pannello errori (`admin/errors/index.blade.php`): casella "Seleziona tutti" che spunta le caselle della pagina corrente (30 errori), senza toccare controller e rotte (nessun test: è solo JavaScript nella vista)
- [x] Telegram: webhook registrato il 2026-11-25 su `https://unlimiteddb.mandich.dev/telegram/webhook` (con `secret_token`, `allowed_updates=["message"]`); prima non ce n'era nessuno
- [x] Telegram: ruotare il token del bot da BotFather (`/revoke`, il token è finito in chiaro in una conversazione), aggiornare `.env` di vecchio e nuovo sito, riavviare i container e controllare di nuovo `getWebhookInfo`; provare `/search` dal bot
- [x] Cutover, resti sistemati il 2026-11-25: `APP_URL` del nuovo `.env` ora `https://unlimiteddb.mandich.dev` (container ricreati), cron `schedule:run` di `SWUDB_app` commentato, `pcntl` presente in `app` e `worker`; il vecchio sito risponde 404 su `unlimiteddb-old.mandich.dev` perché è stato fermato apposta con `docker compose down` (VM lenta; volumi e backup in `~/backup/pre-cutover-2026-11-24` intatti, per riaccenderlo: `cd ~/sites/SWUDB && docker compose up -d`)
- [x] (piano 18, Step 5: nessun errore, `riccardomandich` è spento di proposito) `~/scripts/backup.sh` (cron del martedì 00:00) sostituito il 2026-11-26 con la versione che salta i siti non attivi (prima, con `set -e`, `SWUDB` fermo avrebbe bloccato il backup di tutti i siti); provato a mano: dump di `unlimiteddb` ok (56 MB), ma `riccardomandich` risulta saltato pur avendo il database in esecuzione, da verificare il nome del servizio nel suo compose. Nota sulla Action del branch `laravel`: un push riaccende il vecchio sito, ma su `unlimiteddb-old`, quindi non tocca la produzione
- [x] 2026-11-26: `TelegramServiceTest` ha il test sul `deleteMessage` senza id e la prova dal vivo (saltata di default, `TELEGRAM_LIVE_TEST=1`) che invia un messaggio vero e lo cancella sempre in un `finally`; nessun altro test manda messaggi veri (richieste simulate); da eseguire insieme al resto della suite
- [x] (eseguito il 2026-11-25) Dopo la chiusura in blocco degli errori con SQL: `UPDATE system_errors SET resolved_at = NOW() WHERE status = 'resolved' AND resolved_at IS NULL`

## Aggiornamento 2026-12-10
- [x] README, `todo.md` e indice dei piani allineati ai piani 13, 15 e 16–18
- [x] Commit e push su `new` dei piani 16–18 (2026-12-11, versione 1.0.5)
- [x] Rilanciare la suite sul computer di sviluppo (in cloud, 2026-12-11: 192 passati, 1 saltato, 579 asserzioni)
- [x] Commit e push della correzione alla curva dei costi e dei documenti

## GitHub Action solo quando serve (2026-12-16, modifica piccola, senza piano)
- [x] `deploy-unlimiteddb.yml` e `test.yml` hanno `paths-ignore: '**.md'`: un push di soli file `.md` non avvia test, build e deploy; README aggiornato
- [x] Verificato su GitHub il 2026-12-17: un push di soli `.md` non avvia nulla, né su `new-*` né su `new`; un push con anche altri file fa partire tutto

## Riquadro coperto dallo sfondo (2026-12-17, modifica piccola, senza piano)
- [x] `<x-modal>`: aggiunto `relative` al riquadro. Con Tailwind 4 la classe `transform` da sola non lo solleva più sopra lo sfondo, che a fine animazione lo copriva (vale per tutti i riquadri del sito)
- [x] Conferma di eliminazione account nel profilo (stesso `<x-modal>`) provata da telefono il 2026-12-17

## Backlog (non pianificato in dettaglio)
- Deck-building guidato per principianti
- Apertura digitale dei booster pack
- Endpoint API autenticati con token Sanctum (ex 11.3)

## Fix 2026-12-20 — scan lento a DB vuoto

- [x] La lista delle varianti in attesa era una sola chiave di cache riscritta sotto lock a ogni pagina (`smista_s` fino a 200 s, `LockTimeoutException`, pagine rimandate). Ora una chiave per pagina (`CardScanRun::addWaiting($page, ...)`) e accodamento a pagine in `advance()`; README aggiornato (Scansione carte)
- [x] Test `tests/Feature/Services/CardScanRunWaitingTest.php` corretti dopo il primo giro dell'action (lo stato di prova non aveva `message_id`); verificare che la suite passi sul branch
- [ ] Deploy solo dopo la fine dello scan in corso (cambia la forma della lista in cache), poi verificare che il prossimo scan a DB vuoto non rallenti

## Fix 2026-12-20 sera — scan fermo con `pending` > 0

- [x] Dopo il fix della lista per pagina lo scan da zero è arrivato in 41 minuti (era 3 ore) ma non si è chiuso: restavano circa 1800 varianti non salvate e `pending` bloccato. Causa più probabile: `advance()` accodava ~7900 job carta in un solo job con `timeout` 120 s, ucciso a metà (manca nel log la riga "accodate"). Ora un `QueueWaitingVariantsJob` per pagina; `failed()` in `ImportCardJob` e nel nuovo job decrementano `pending` e salvano un `SystemError`
- [ ] Verificare in produzione: `failed_jobs` e log del worker (`docker logs unlimiteddb_worker | grep -i -E "fail|timed out|killed"`) per confermare la causa; poi `cache:clear`, svuotare `cards` e rilanciare lo scan da zero

## Fix 2026-12-21 — retro mancante dei leader DJ (SEC 18, 282, 1038)

- [x] L'API manda `reverse` senza `cardImage` per i tre DJ, ma il CDN ha già i retri (`0018b_SWH06_RYXNX_DJ_IT.png`, ecc., HTTP 200 verificato dalla VM). `SwuCardMapper::guessedBackUrl()` ricava l'URL dal fronte (`a`→`b`, `L`→`N` nel codice) solo per i leader con `reverse` e solo se `reverse.cardImage` manca; test in `SwuCardMapperTest`
- [ ] Dopo il deploy: rilanciare `cards:scan` (le carte invariate con immagine mancante vengono riprovate) e controllare `select number from cards where type='leader' and back_art_path is null`

## Scan giornaliero dinamico 2026-12-21

- [x] Scheduler `cards:scan --auto` ogni giorno a mezzanotte: lunedì sempre, altri giorni solo se l'ultimo scan ha salvato carte (`CardScanRun::LAST_PROCESSED_KEY`); salta se uno scan è in corso; nessun tetto (freno: `cache:clear`). Test `tests/Feature/Console/ScanCardsAutoTest.php`
- [ ] Dopo il deploy: controllare che il giorno dopo uno scan con novità ne parta un altro, e che uno senza novità non ne generi
- [x] `release_date` delle carte già a DB allineata alla `legal_date` del set con una UPDATE manuale (10745 righe); le carte nuove prendono ancora la data dello scan

## Lazy loading immagini 2026-12-23

- [x] `loading="lazy"` sulle immagini che ne erano prive: dettaglio mazzo (leader e base), dettaglio carta (fronte e retro), anteprima carta nelle pagine mazzo

## Piano 51: logo Hexmire ([implementationPlan-V-51-logoHexmire.md](implementationPlan-V-51-logoHexmire.md))
- [x] Icone e `logo.svg` composti dal `Dockerfile` (cornice da mandich.dev, copia di riserva)
- [x] Usare `logo.svg` in `application-logo.blade.php`
- [ ] Verificare la build dell'immagine
- [x] Icona della scheda con il logo completo (cornice Hexmire + simbolo)
- [x] Versione negli indirizzi di logo e icone, per non restare in cache

- [x] Avvio del container più leggero: niente `chown -R` sulle immagini in `storage/app` (`docker/entrypoint.sh`)

## Test e notifiche
- [x] Test prima della build e notifiche Telegram di test e build
- [ ] Aggiungere i secret `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID` e aggiornare `deploy-image.sh` sul server
- [x] `bash/all.sh` segue il workflow dopo il push e ne mostra i log (`bash/watch-run.sh`)
- [x] Modifiche a soli script, workflow o versione: test senza deploy (`.github/needs-deploy.sh`)
