# UnlimitedDB

Database delle carte di **Star Wars: Unlimited** in italiano, con (a regime) gestione dei mazzi, gestione della
collezione personale e le altre funzioni tipiche dei siti database per TCG, più un bot Telegram per la scansione
delle nuove carte e le notifiche all'admin.

Sito: <https://unlimiteddb.mandich.dev> (host impostato da `SITE_HOST` nel `.env` della VM, letto dalla label Traefik di `docker-compose.yml`)

> Questo repository è la **ricostruzione da zero** del vecchio progetto SWUDB (che girava su Altervista e
> usava soluzioni pezzotte come il `fireAndForget` con POST HTTP ricorsive). Qui si usano code reali,
> permessi granulari e le best practice di Laravel. La vecchia versione sta nel progetto separato `SWUDB`
> (spostata su `unlimiteddb-old.mandich.dev` con la messa in produzione del 2026-11-25).

> **Questo README descrive il progetto così com'è oggi**, non come sarà a fine implementation plan.
> Ciò che non funziona ancora è indicato esplicitamente ("Non ancora implementato"). La roadmap sta in
> [`todo.md`](todo.md) (voci generiche), nella cartella [`todo/`](todo) (avanzamento di ogni piano) e negli implementation plan numerati, il cui indice e ordine di esecuzione sono in [`implementationPlan-V-ricostruzioneUnlimitedDB.md`](implementationPlan-V-ricostruzioneUnlimitedDB.md).

## Stato attuale

**Funziona**
- Registrazione/login (Breeze) con verifica email, profilo utente.
- Permessi granulari (spatie/laravel-permission) e ruolo `admin`.
- Gestione utenti (`/admin/utenti`, permesso `users.manage`, piano 25): elenco con ricerca per nome/email e filtro per ruolo; creazione con email di invito (`UserInvitationNotification`, il link porta alla scelta della password, che verifica anche l'email); scheda utente con conteggi, modifica di nome ed email (un'email nuova va riverificata), invio del reset password, reinvio della verifica o verifica manuale, ruoli e permessi diretti (descrizioni in `UserManagementController::PERMISSION_LABELS`), eliminazione con conferma (mazzi, collezione, proxy e prestiti cadono con le chiavi esterne). Protezioni: non ci si elimina da soli, non ci si toglie il ruolo admin né l'accesso alla gestione, resta sempre almeno un admin.
- Il nome utente è **unico** (è negli indirizzi dei mazzi): migration `2026_12_12_230000_add_unique_name_to_users_table` e regola `unique` in registrazione, profilo e gestione utenti. Se il database ha già doppioni la migration fallisce; per trovarli: `SELECT name, COUNT(*) FROM users GROUP BY name HAVING COUNT(*) > 1;`.
- Pagina admin errori di sistema (`/admin/errori`): lista con filtro per stato, cambio stato singolo e bulk.
- Pagina admin espansioni (`/admin/espansioni`, permesso `expansions.manage`): una riga con form inline per espansione per correggere `legal_date`, `rotation`, `group_main_expansion` e `confirmed`.
- Prezzi Cardmarket (piano 54): importazione quotidiana, pagina admin `/admin/prezzi`, prezzi in catalogo, scheda carta, mazzi e carte mancanti, valore della collezione `/collezione/valore` (vedi "Prezzi Cardmarket").
- Comando `cards:scan` + `ImportCardsFromSwuApiJob`, `ImportCardJob` e `DownloadCardImageJob` (import carte, espansioni, aspetti, tratti e immagini; job per pagina, per carta e per immagine sulla coda `scan`, carte invariate saltate, lock e mail con tetto), schedulato ogni lunedì 00:00 (vedi "Scansione carte").
- Email `NewCardsEmail` e `AdminScanReportEmail`, con anteprima su `/render-mail/{type}`. Il template `emails/md-new-cards.blade.php` linka `cards.new-releases` (con `since` in formato `gg/mm/aaaa`) e `cards.show`, e regge anche una collezione vuota.
- Logo (cornice personale + `public/icon-mine.svg`) e icone generati dal `Dockerfile` (vedi "Logo e icone del sito").
- Worker delle code (servizio `worker` nel compose di sviluppo; `app` e `worker` condividono la stessa immagine `unlimiteddb:dev`).
- `TelegramService` (facade `Http`, nessun SDK) con `TelegramActionResult`: invio, modifica e cancellazione di messaggi (anche più di uno insieme), invio di foto e album, tastiere inline e risposta ai pulsanti; senza `TELEGRAM_BOT_TOKEN` o `chat_id` non parte nessuna richiesta HTTP.
- Bot Telegram (piano 09): webhook `POST /telegram/webhook` gestito da `TelegramController` (fuori da qualunque gruppo `auth`, esente da CSRF in `bootstrap/app.php`). Il controller accetta la richiesta solo se l'header `X-Telegram-Bot-Api-Secret-Token` coincide con `TELEGRAM_WEBHOOK_SECRET` (con il secret non configurato risponde sempre 403). Comandi: `/scan` (solo dalla chat `TELEGRAM_ADMIN_CHAT_ID`: mette in coda `ImportCardsFromSwuApiJob`) e `/search <nome carta>` (vedi "Bot Telegram"); qualunque altro testo riceve l'elenco dei comandi. `NotifyAdminJob` (in coda) invia un messaggio alla chat admin; per ora nessun codice lo mette in coda. Il webhook va registrato una volta con `setWebhook` (vedi "Bot Telegram").
- Admin errori: vista di dettaglio `/admin/errori/{id}`, componenti `<x-flash-message>` e `<x-badge>`, lista paginata.
- Pannello Log viewer (`opcodesio/log-viewer`), linkato dal menu utente a chi ha il permesso `log.viewer`.
- Footer legale e pagine GDPR (piano 44): il componente `<x-site-footer>` (nei layout `app` e `guest`) mostra il disclaimer "sito fan made, nessun legame con gli autori del gioco", i link alle pagine `/privacy`, `/cookie` e `/note-legali` (`LegalController`, viste in `resources/views/legal/` con il wrapper `<x-legal-page>`) e la versione del sito (`config('app.version')` = `APP_VERSION`, aggiornata dagli script `bash/*.sh` in `.env-overrides`). Titolare e contatto stanno in `config/legal.php`: **imposta `LEGAL_CONTACT_EMAIL` nel `.env` di produzione**, finché manca la privacy policy dice "contatto non ancora impostato"; cambia `updated_at` quando modifichi i testi. Il sito usa solo cookie tecnici (sessione, `XSRF-TOKEN`, "ricordami") e **non fa richieste a domini esterni**: il font Figtree arriva da `@fontsource/figtree` (import in `resources/js/app.js`, non in `app.css`, così Vite riscrive gli url dei `.woff2`) e Chart.js (statistiche dei mazzi) da `public/vendor/bladewind/js/chart.js`. Il componente `bladewind/textarea` con `toolbar` caricherebbe Quill da jsdelivr: oggi nessuna pagina lo usa, non attivarlo senza copiare Quill in locale (c'è un test che cerca `bunny`, `cdnjs` e `jsdelivr` nelle pagine).
- Footer in fondo alla pagina: nei layout `app` e `guest` il contenitore è una colonna alta almeno quanto lo schermo (`flex min-h-screen flex-col`) e il contenuto ha `flex-1`, quindi nelle pagine corte il footer sta in fondo allo schermo e in quelle lunghe in fondo alla pagina (non è fisso sopra il contenuto). Un layout nuovo deve rispettare la stessa struttura.
- Ristampe (piano 45): pagina pubblica `/ristampe` (`ReprintController`, `ReprintFinder`, vista `cards/reprints.blade.php`), voce "Ristampe" nel menu. Per ogni set base (con carte originali) elenca le carte che hanno una stampa anche in un altro set, promo comprese, con un badge per ogni altro set che porta a quella stampa; `set` filtra un solo set, `solo_base=1` considera solo i set base. I segnalini sono esclusi e il set è l'espansione principale (`group_main_expansion`). **Limite:** l'import non collega una ristampa alla prima stampa, quindi due originali sono considerati la stessa carta se coincidono nome, sottotitolo, tipo, costo, potenza e vita; le varianti seguono `original_card_id`.
- Catalogo carte pubblico `/carte` (anche per gli ospiti): griglia paginata (24 carte per pagina) di `<x-card>` con l'ordinamento di default di `CardBuilder` (Leader, Base, poi aspetti, tipo, costo, nome, `legal_date` dell'espansione e numero). Il componente `<x-cards-filter>` usa `<x-multi-datalist>` (suggerimenti testuali con chip rimovibili per espansioni e tratti) e `<x-range-slider>` (slider a doppio input con limiti dal database per costo, salute, potenza). `CardSearch` implementa la logica reale dei filtri via parametri GET (multi-valore in AND per aspetti e tratti, e `whereIn` per espansioni, tipi, rarità e arene). Dal piano 28 il filtro cerca anche per **testo della carta** (`testo`: campi `text` e `deploy_text`), per **rarità** (`rarita[]`, elenco fisso in `CardSearch::RARITIES`) e per **arena** (`arene[]`, valori presenti nel database) e il **nome** cerca anche nel sottotitolo (`title`, es. "Faithful" trova Luke Skywalker - Faithful Friend). Il filtro per **espansione** non esclude le carte che nei set scelti hanno solo una versione (es. un set di sole promo): in `/carte` e nell'API si vede la carta base se è in uno dei set, altrimenti una sola sua variante presente lì; nella ricerca dell'editor mazzi e in `/collezione?stato=possedute|mancanti` si vede sempre la carta base; in `/collezione` con `stato=tutte` si elencano tutte le stampe dei set (`CardSearch::filterExpansions()`, parametri `includeVariants` e `baseCards`). Il componente è uno solo, quindi i campi nuovi compaiono in `/carte`, `/collezione` e nella ricerca dell'editor mazzi. Limite noto: nel database il testo delle carte contiene codice HTML (`<strong>`, `<br>`...), quindi cercare parole come "strong" o "br" trova carte a caso; non si risolve senza cambiare i dati importati. La navigazione (`layouts/navigation.blade.php`) funziona anche per gli ospiti (link Login/Register): voci "Carte", "Mazzi" e "Ultime uscite" per tutti, "Collezione" per i loggati; le voci di amministrazione stanno nel menu a tendina col nome utente e sotto i 768px (`md`) tutto passa nel menu a comparsa. Pagina di dettaglio `/carte/{expansion}/{number}` (`cards/show.blade.php`, con componenti Bladewind): immagine fronte (con pulsante "Gira la carta" e flip 3D verso il retro, per le carte che ne hanno uno), aspetti, tratti, tipo, rarità, costo, vita, potenza, arena, artista, abilità e abilità "Da schierato", poi il riquadro "Usata nei mazzi (N)" (piano 29): i mazzi che contengono la carta, contando solo l'**ultima versione** di ogni mazzo e solo quelli che chi guarda può vedere (pubblici e propri), ordinati per copie decrescenti e poi per ultima modifica, con nome (link al mazzo), proprietario, formato, leader e `×copie`; ne mostra 12 e il resto è la riga "…e altri N" (la scheda di una variante rimanda già all'originale, e i mazzi contengono solo originali). Pagina "Ultime uscite" `/nuove-uscite` (`cards/new-releases.blade.php`): un datepicker Bladewind (formato `gg/mm/aaaa`, limiti tra la prima e l'ultima data di inserimento) sceglie la data `since` (default: la data di inserimento più recente); le carte con `release_date` da quel giorno in poi (cioè inserite nel sito da quel giorno, vedi `release_date` in "Database") sono paginate (24 per pagina), con l'ordinamento di default (`CardBuilder::withDefaultOrder()`), e raggruppate per data di inserimento all'interno della pagina.
- Mazzi, pagine (piano 07): lista `/mazzi` (solo l'ultima versione di ogni mazzo, con la copertina `<x-deck-cover>`: base dietro e leader davanti, per Twin Suns le metà sinistre dei due leader affiancate; con un modulo di ricerca a filtri GET (piano 28: `cerca` = nome del mazzo, `leader` = nome o titolo di un leader, `formato` = `premier`/`eternal`/`twin_suns`, `miei=1` = solo i propri, per i loggati; i filtri restano nei link di paginazione e con un filtro attivo l'elenco vuoto dice "Nessun mazzo corrisponde ai filtri"; le due scorciatoie `Deck::latestVersions()` e `Deck::visibleTo($utente)` sono riusate dagli altri piani), elenco a schede adatto al telefono con i pulsanti "Vedi", "Modifica" (solo i propri), "Copia" e "Carte mancanti" (loggati); pulsanti "Nuovo mazzo" e "Importa mazzo"), creazione `/mazzi/crea`, vista di sola lettura `/mazzo/{utente}/{mazzo}/{versione?}` con unità raggruppate assieme e indicatore di arena (`Terrestre`/`Spaziale`) su ciascuna riga per facilitare il montaggio fisico del mazzo, anteprima al passaggio del cursore (desktop hover con overlay fluttuante) e al tocco (popup modale su mobile), statistiche del mazzo incorporate a fondo pagina (curva dei costi interattiva con toggle per tipo a badge, grafico a linee di potenza e vita medie per costo, grafico a torta degli aspetti con fette zebrate multi-aspetto, grafico a torta delle rarità con palette ufficiale, e tratti più presenti), cronologia versioni `/mazzo/{utente}/{mazzo}/versioni`. Confronto `/mazzi/confronto?a=ID&b=ID` (piano 31, `DeckController::compare` e `DeckComparer`): due mazzi qualsiasi tra quelli visibili, o due versioni dello stesso mazzo (una versione è una riga di `decks`, quindi un solo meccanismo serve per entrambi), scelti con due menu a tendina (etichetta `utente · mazzo vN`, tutte le versioni dei mazzi visibili). Mostra somiglianza (copie in comune su dimensione del mazzo più grande, in percentuale: stesso mazzo = 100), carte in comune, solo in A, solo in B, quantità diverse, leader e base affiancati e le curve dei costi con barre CSS (senza Chart.js né CDN); leader e base non entrano in liste, dimensioni, somiglianza e curve. Punti d'ingresso: "Confronta mazzi" in `/mazzi`, "Confronta" in `decks/show` e "Confronta con la precedente" su ogni versione in `decks/versions`. Probabilità di pescata `/mazzo/{utente}/{mazzo}/pescate/{versione?}` (piano 30, `DeckController::draws` e `DrawProbability`): per ogni carta del mazzo (leader e base esclusi) la probabilità di averne almeno una copia nella mano iniziale e ai turni 2, 3, 4 e 6, più un riepilogo della mano iniziale (almeno una carta di costo 2 o meno, almeno due di costo 3 o meno, almeno due unità, carte attese per tipo). È un calcolo esatto con la distribuzione ipergeometrica (si pesca senza reinserire), non una simulazione. **Ipotesi di regolamento**, da verificare sul regolamento ufficiale: mano iniziale di 6 carte e 2 carte pescate a ogni turno dopo il primo (costanti `DrawProbability::OPENING_HAND` e `DRAW_PER_TURN`, modificabili dalla pagina con `mano` e `pesca`); il **mulligan non è calcolato**, e la pagina dichiara le ipotesi in chiaro. Sotto le 10 carte compare l'avviso "mazzo troppo piccolo". Link "Probabilità di pescata" in `decks/show` e `decks/edit`. Pagina di deck-building `/mazzo/modifica/{utente}/{mazzo}` con ricerca carte e filtri integrati, link diretti alla scheda della carta, colonna tipo carta allineata a larghezza fissa, salvataggio batch con avviso modifiche non salvate, e statistiche incorporate a fondo pagina.
- Versioni e copia dei mazzi: le versioni precedenti all'ultima sono in sola lettura (avviso in `decks/show`, niente "Modifica mazzo"). Chi può vedere un mazzo ma non modificarlo, o guarda una versione vecchia, ha il pulsante "Copia come nuovo mazzo" (`POST /mazzi/copia/{utente}/{mazzo}/{versione?}`, `DeckController::copy`): crea un mazzo privato `copia di <nome>` (con suffisso `(2)`, `(3)`... se il nome esiste già) alla versione 1. La copia non porta con sé il collegamento di origine; il proprietario di un mazzo collegato può spuntare "Copia anche il collegamento" (campo `with_source`).
- Mazzi aggiornabili (piano 49): l'import da link salva sul mazzo `source_url`, `source_synced_at` e, se il link è di questo sito (host di `APP_URL`; pagina, editor o API del mazzo), `source_deck_id`: in quel caso il mazzo si legge dal database, senza richieste HTTP, con gli stessi permessi di `decks.show`, e la copia prende anche i tag. "Aggiorna dal link" (`POST /mazzo/modifica/{utente}/{mazzo}/aggiorna`, `decks.refresh`, solo manuale, 10 al minuto) rilegge la sorgente (per i mazzi del sito sempre l'**ultima** versione) e, solo se le carte sono diverse, crea una nuova versione (`Deck::createNextVersion()`, la stessa di "Crea nuova versione") con la lista della sorgente: le modifiche a mano restano nella versione precedente. Le righe non riconosciute sono saltate e segnalate. Se la sorgente è sparita o non è più visibile il mazzo non cambia. I mazzi importati prima di questo piano, o da file, non hanno il collegamento. **Non c'è il collegamento degli account** per rimandare le modifiche alla sorgente: nessun sito importabile ha API documentate per modificare i mazzi.
- Pagine di errore (piano 47, `resources/views/errors/`): 401, 403, 404, 419, 429 e gli altri 4xx usano il layout del sito; 500, 503 e gli altri 5xx usano `<x-error-layout>`, senza menu, sessione né database. Un `Route::fallback` in fondo a `routes/web.php` fa passare anche gli indirizzi inesistenti dal gruppo `web` (le rotte nuove vanno messe **sopra**).
- Tag dei mazzi (piano 39, `Tag`, tabelle `tags` e `deck_tag`): fino a 5 tag per mazzo, scelti tra quelli di base (Aggro, Control, Budget, Meta, inseriti dalla migrazione) o scritti dal proprietario nelle impostazioni (campo "Nuovi tag", da 2 a 30 caratteri, separati da virgola; "Aggro" e "aggro" sono lo stesso tag, `slug` in minuscolo). Valgono per tutte le versioni (`DeckController::update` li sincronizza su ognuna; nuova versione e copia li ereditano) e si vedono sotto il formato nella lista `/mazzi` e nella pagina del mazzo; il filtro `?tag=` della lista offre i tag di base e quelli di mazzi visibili a chi guarda. I tag personalizzati che nessun mazzo usa più si cancellano da soli (`Tag::pruneUnused()`).
- Condivisione dei mazzi (piano 40): la pagina di un mazzo **pubblico** ha il riquadro `decks/partials/share.blade.php` (Alpine) con "Condividi…" (menu di sistema, visibile solo dove `navigator.share` esiste), "Copia link" e le scorciatoie Telegram, WhatsApp e X; il link è sempre quello dell'ultima versione (`/mazzo/{utente}/{mazzo}`). L'anteprima del link (`og:image`, `og:description`) usa l'arte del primo leader e nomina leader e base; un mazzo privato non ha né pulsanti né immagine (al proprietario la pagina suggerisce di renderlo pubblico).
- Gestione dei mazzi (piano 26): nella pagina di modifica il riquadro "Impostazioni del mazzo" cambia nome e visibilità (di **tutte** le versioni) e formato (solo dell'ultima) con `PATCH /mazzo/modifica/{utente}/{mazzo}`; "Elimina mazzo" (`DELETE`, con conferma) toglie tutte le versioni, con le loro carte e i prestiti. Le versioni di un mazzo sono le righe con stesso proprietario e stesso nome (`Deck::versionChain()`). Il nome non può contenere `/`, `\`, `?` o `#` (rompono gli indirizzi): la regola è `Deck::nameRules()`, usata da creazione, import e impostazioni.
- Mazzo assemblato e versioni (piano 26): creando una versione il segno "assemblato" passa alla nuova; nelle carte mancanti le altre versioni dello stesso mazzo non contano come altri mazzi (migrazione `2026_12_14_230000` per i dati esistenti).
- Export/import dei mazzi (piano 07, Step 7.7). Export: `GET /mazzo/{utente}/{mazzo}/esporta/{txt|json}/{versione?}` (download, stessi permessi di `decks.show`) con `DeckExporter`: il TXT ha le sezioni `Leaders`/`Base`/`Deck`/`Sideboard` con righe `{copie} | {nome}[ | {titolo}]`, il JSON è nel formato ufficiale (id `{ESPANSIONE}_{numero}` con il numero a 3 cifre, es. `LAW_007`, come negli export di swudb.com; chiavi `leader`, `secondleader` per Twin Suns, `base`, `deck`, `sideboard`). Import: `/mazzi/importa` (solo loggati, `DeckImportController` e `DeckImporter`) da file TXT/JSON (max 2 MB) o da URL https (i link `swudb.com/deck/...` sono riscritti verso la loro API); il formato è riconosciuto dal contenuto, il JSON nativo di swudb.com è convertito, la sideboard viene importata (piano 50). Il **nome** è facoltativo: se lasciato vuoto si usa quello del mazzo importato (`metadata.name` o `deckName` nel JSON, il nome del mazzo per i link di questo sito), con `/ \ ? #` sostituiti da `-` e, se già usato, un suffisso `(2)`, `(3)`...; il TXT non contiene il nome, quindi in quel caso va scritto. L'import è fail-soft: le righe non riconosciute non bloccano il mazzo, finiscono in un avviso nell'editor, e se non si riconosce nessuna carta non si crea nulla. L'URL è controllato contro l'SSRF (solo https, host con indirizzo pubblico, nessun redirect seguito, timeout, risposta max 1 MB, content-type JSON o testo).
- Sideboard (piano 50): sta nella tabella `deck_sideboard_cards` (relazione `Deck::sideboard()`), così `cards()` resta il solo mazzo principale. Nell'editor si aggiunge dalla ricerca ("Side") o spostando le copie con "→ Side" / "→ Mazzo". Regole (avvisi, non bloccano il salvataggio): Premier ed Eternal massimo 10 carte, niente leader e basi, limite di copie su mazzo + sideboard insieme; Twin Suns non la ammette. Conta tra le carte che servono (mancanti, lista da copiare, mazzi assemblati, desideri); resta fuori da statistiche, probabilità di pescata e somiglianza del confronto, che la mostra in un riquadro a parte. Versioni, copie, import/export, aggiornamento da link e API la includono. I mazzi importati prima la recuperano con "Aggiorna dal link".
- Carte mancanti/presenti di un mazzo (piano 08, Step 8.3; acquisti, proxy e prestiti dai piani 20, 21 e 22): `/mazzo/{utente}/{mazzo}/delta/{versione?}` (solo loggati, visibile se il mazzo è visibile) confronta il mazzo con la collezione **di chi guarda** tramite `DeckGapCalculator`. Riepilogo in copie, toggle `?mostra=mancanti` / `?mostra=presenti` / `?mostra=tutte` (la terza, piano 23, è una panoramica: una riga per carta del mazzo con la ripartizione in badge Presente / Prestito / In un altro mazzo / Mancante, più "Proxy utilizzabile"); in modalità "mancanti" distingue le copie mancanti del tutto da quelle impegnate in altri mazzi assemblati dell'utente, e in tutte le viste una riga "Anche in: ..." dice quali altri mazzi assemblati contengono la carta. Linkata da `decks/show` (solo loggati) e `decks/edit`.
  - **Le proxy non coprono le carte** (piano 24): una carta per cui c'è solo una proxy resta tra le mancanti (o impegnate altrove), con il badge "Proxy utilizzabile ×N" e "−1 proxy"; "Proxy +1" compare solo se le proxy non bastano.
  - Tre fonti di copie, nell'ordine in cui si assegnano **per ogni mazzo** (piano 23): copie **vere** (la collezione, varianti comprese), **prestiti** (copie prese da altri giocatori, tabella `card_loans`, con il solo nome libero di chi presta) e **proxy** (tabella `proxy_cards`). Le vere e le proxy sono dell'utente e valgono per tutti i suoi mazzi; un prestito è invece segnato per **un solo mazzo** (`card_loans.deck_id`) e copre solo quello, perché ai tornei le proxy non si possono usare: segnando un prestito su una carta con proxy, per quel mazzo la carta risulta coperta dal prestito e la proxy resta nel profilo. Gli altri mazzi assemblati dell'utente si servono per primi, in ordine di id (ognuno prende vere, poi i suoi prestiti, poi proxy); questo mazzo si serve con quello che resta e, se dopo copie vere e prestiti gli manca ancora qualcosa, la parte che gli altri mazzi hanno preso tra le copie vere è "impegnata altrove", il resto "mancante". Le proxy libere (non usate dagli altri mazzi assemblati) si contano a parte, dentro queste due quote. Il riepilogo ha le tessere Richieste, Presenti, Prestiti, Proxy utilizzabili, Impegnate altrove e Mancanti.
  - Sulle righe di "Mancanti del tutto" e "Impegnate in altri mazzi assemblati" ci sono i pulsanti di `<x-gap-actions>`: "Comprata +1" (aggiunge una copia della versione base alla collezione; se ne mancano più di una c'è anche "Comprate tutte", e nel menu delle varianti il pulsante ×N; la freccia apre il menu delle varianti; `POST /collezione/aggiungi` **somma** alla quantità esistente, a differenza di `PATCH /collezione` che la sostituisce), "Proxy +1" (`PATCH /proxy` con un `delta`) e "Prestito" (riquadro con nome di chi presta, con suggerimenti dai nomi già usati, e numero di copie; `POST /prestiti` vuole anche il `deck_id` del mazzo della pagina e somma alla riga dello stesso mazzo, persona e carta; il pulsante resta anche sulle carte con proxy). `<x-gap-actions>` ha i flag `buy`, `proxy` e `loan` per mostrare solo i pulsanti che servono.
  - In modalità "presenti" c'è anche la sezione "Coperte da prestiti" (una riga `nome ×copie` per prestito **di questo mazzo**, con "Restituita": `DELETE /prestiti/{prestito}` elimina la riga; a fine torneo i prestiti si cancellano, non si archiviano). In cima alla pagina, in qualunque vista, il riquadro "Prestiti per questo mazzo" ha un pulsante "Restituisci tutto a {nome}" per persona (`DELETE /prestiti` con `deck_id` e `lender_name`, `loans.destroy-lender`, dopo conferma).
  - Dopo ogni azione la pagina si ricarica conservando lo scorrimento (`sessionStorage`), perché mancanti/presenti/impegnate si calcolano lato server. Le proxy sono per utente, i prestiti per mazzo (una nuova versione del mazzo prende i prestiti del suo autore); né le une né gli altri entrano nell'export/import dei mazzi.
  - Lista da copiare o scaricare (piano 23, riquadro in cima alla pagina): elenca le carte che mancano, una riga `{quantità}x {espansione} {numero} {nome} - {titolo} ({rarità})` (senza titolo si toglie anche il trattino). Parte da "mancanti del tutto" **più** le copie impegnate in altri mazzi assemblati (per la lista contano come mancanti); le carte con proxy sono comprese (la casella "Escludi quelle di cui ho una proxy" le toglie), un'altra casella aggiunge le copie coperte da prestiti, e le caselle delle rarità filtrano solo la lista, non la pagina. Il numero ha gli zeri iniziali fino alle cifre del numero più alto dell'espansione (un set da 20 carte → 2 cifre, uno da 256 → 3), così le liste per scatolone bulk e raccoglitore si ordinano bene. "Copia" usa la Clipboard API, "Scarica .txt" salva `{mazzo}-v{versione}-mancanti.txt`; la lista si compone nel browser (Alpine, `gapExport`) dai dati calcolati dal server (`exportRows`).
  - PDF delle proxy (piano 53, riquadro "Stampa proxy"): fogli A4 con 9 carte da 63×88 mm e segni di taglio, una per copia; le immagini orizzontali (leader e basi) sono ruotate, le carte a due facce escono come due carte. Di default entrano mancanti, impegnate altrove, prestate e quelle con proxy, ma solo di rarità Rara, Leggendaria e Speciale; tre caselle tolgono proxy, prestiti e impegnate, più il filtro per rarità, e in "Aggiungi singole carte" si sceglie per ogni carta lasciata fuori quante copie stampare (da una a tutte, o tutte le carte insieme). Si possono aggiungere copie dei segnalini ufficiali (tipi fuori da `Card::DECK_TYPES`, una sola volta se ristampati) e dei token personali (`ProxySheet`). Il PDF si compone **nel browser** (`resources/js/proxy-print.js` e `proxy-pdf.js`, libreria npm `pdf-lib` caricata solo al primo download): la VM serve solo le immagini. Le immagini importate sono larghe circa 400 pixel (misura `w400` dell'API), quindi il testo piccolo in stampa è un po' morbido.
- Token personali (piano 53): pagina `/token` ("I miei token", nel menu utente), tabella `custom_tokens`. Immagine JPG/PNG/WebP fino a 5 MB e 3000 pixel per lato, lato corto almeno 250 pixel, proporzione 63:88 (tolleranza 3%), verticale o orizzontale; `CustomTokenImage` la risalva in JPEG 744×1039 in `storage/app/public/tokens/{utente}/`. Massimo 50 per utente, visibili ed eliminabili solo dal proprietario (il file ha un nome casuale ma è servito da nginx come le altre immagini). Eliminando token o utente si cancellano i file. Il limite di upload di PHP (8 MB) è impostato nel `Dockerfile`; in locale serve un `upload_max_filesize` di almeno 5 MB. I file stanno in `storage/`, non nel dump del database.
- Collezione (piano 08): tabella `collection_cards` (una riga per utente e carta, `UNIQUE(user_id, card_id)`: dal piano 14 non c'è più la colonna `variant`, ogni versione di una carta è una carta a sé), pagina `/collezione` (solo loggati) con gli stessi filtri di `/carte` e una quantità su ogni carta, salvata senza reload con `PATCH /collezione` (quantità 0 = riga eliminata).
- Completamento dei set (piano 33, `SetCompletion` e `CollectionController::sets`): pagina `/collezione/set` (solo loggati con email verificata) con, per ogni set, `possedute su totali`, barra e percentuale, più il riepilogo complessivo. Si contano le **carte originali**: averne una qualunque versione (normale, Hyperspace, Showcase...) vale come averla (la collezione si riporta all'originale con `COALESCE(original_card_id, id)`) e due versioni della stessa carta contano una volta. I set sono le espansioni principali (`group_main_expansion` vuoto o uguale al proprio codice, come nelle opzioni del filtro), quindi i sottoinsiemi e le promo non gonfiano il totale; i set senza carte non compaiono; ordine per `legal_date` dal più recente. Il link "Vedi le mancanti" apre `/collezione?espansioni[]=CODICE&stato=mancanti`. In `/collezione` il parametro `stato` (`tutte`, default come prima e con le varianti, `possedute`, `mancanti`) ha tre pulsanti sopra il filtro: con `possedute` e `mancanti` si mostrano solo gli originali (posseduta = c'è una riga di collezione dell'utente per la carta o per una sua variante); `stato` vale solo per la collezione (non è in `CardSearch::FILTER_KEYS`) e si conserva nella paginazione. Link "Completamento dei set" nell'header di `/collezione`.
- Lista desideri (piano 32): pagina `/desideri` (solo loggati con email verificata, `WishlistController`), tabella `wishlist_cards`. Un elenco personale delle carte che vuoi procurarti, con la quantità desiderata, **per carta originale** (vale qualunque versione). Si aggiunge dalla scheda della carta ("Aggiungi ai desideri", poi "Desiderata ×N" con `−1` e "Togli"); nella lista ogni carta ha `−`/`+`, "Togli" e `<x-gap-actions :proxy="false" :loan="false">` ("Comprata +1" e menu varianti). **Quando entrano copie in collezione (in qualunque versione) il desiderio scende di altrettante** (`WishlistCard::consume()`, piano 34): a zero la riga sparisce. Vale per le copie in più: `POST /collezione/aggiungi` conta quelle aggiunte, `PATCH /collezione` la differenza tra la quantità nuova e quella di prima; abbassare la quantità in collezione **non** tocca i desideri. Entrambe le rotte rispondono con `wishlist_removed` e `wishlist_quantity` (copie ancora desiderate, `null` se la carta non era desiderata). La pagina ha 24 carte per volta; "copia"/"scarica" comprendono sempre tutta la lista. La lista si copia o scarica (`.txt`) nello stesso formato delle carte mancanti, `{quantità}x {espansione} {numero} {nome} - {titolo} ({rarità})`, con i numeri riempiti di zeri fino alle cifre del numero più alto dell'espansione (stessa regola di `decks.gap`: le due logiche vanno tenute uguali) e filtro per rarità. Voce "Desideri" in navigazione tra "Collezione" e "Ultime uscite", solo per i loggati.
  - Dalla collezione (piano 35): in `/collezione` ogni carta mostra le copie desiderate con `−`/`+` (rotta `wishlist.adjust` sull'originale, `data-wish` nella vista) e c'è il link "Lista desideri".
  - Dai mazzi (piano 36): in "Carte mancanti" il pulsante apre un riquadro (`decks/partials/wishlist-modal.blade.php`, Alpine `deckWishlist`) con l'elenco di ciò che verrà aggiunto e tre caselle: con proxy (accesa), in prestito (accesa), impegnate in altri mazzi (spenta). `POST /desideri/mazzo` ricalcola tutto lato server con `WishlistFiller::fromGap()` e `raise()`: la quantità desiderata sale fino a quella necessaria, non si somma e non scende mai, quindi ripetere il comando non raddoppia. La formula è anche nel JavaScript del riquadro: le due vanno tenute uguali.
  - Completa la collezione (piano 37): in `/desideri`, due numeri (carte del mazzo, default 3; leader e basi, default 1). Per ogni carta originale dei tipi `Card::DECK_TYPES` il desiderio sale finché possedute + desiderate arrivano a N (`WishlistFiller::fill()`, `POST /desideri/completa`). **Non toglie e non abbassa mai** un desiderio (la pagina lo avvisa); con 0 quel gruppo di carte non viene toccato. I token non sono compresi.
  - Carte nuove (piano 38): `users.wish_new_cards` e `users.wish_new_leaders_bases` (default 0 = niente), modificabili dal profilo (`PATCH /profile/wishlist`) e dalle "Opzioni avanzate" della registrazione, dove si scelgono in modo indipendente "carte che esistono già" (riempie subito con `fill()`) e "carte che usciranno" (salva i numeri); la coppia di numeri è la stessa per le due scelte. A fine scansione `ImportCardsFromSwuApiJob::finish()` chiama `WishlistFiller::addNewCards()`: entrano gli originali creati da quando è partito lo scan, senza toccare desideri già presenti. Uno scan ripreso con `cards:scan --page=N` conta anche le carte salvate dallo scan interrotto: l'avvio del primo scan non concluso resta in cache (`cards-import:unfinished-since`) finché uno scan arriva in fondo, e vale anche per il messaggio finale e le email.
- Dominio dei mazzi (piano 06): enum `DeckFormat` con cast su `Deck`, relazioni `Deck::leaders()` e `Deck::baseCard()`, un validator per formato in `app/Services/DeckValidation/` (scelto con `DeckFormatValidatorFactory::make($deck->format)`) e `DeckPolicy`. Regole implementate: Premier = 1 leader, 1 base, almeno 50 carte escluse leader e base (60 con la base `JTL24`, Data Vault), al massimo `max_copies` copie per carta (default 3) e solo espansioni confermate delle ultime due rotazioni **iniziate** o di una successiva (`Expansion::validExpansions()`): una rotazione inizia quando il suo primo set principale (`group_main_expansion` uguale al proprio codice) raggiunge la `legal_date`; fino a quel giorno le sue carte in anteprima sono già utilizzabili e la rotazione più vecchia resta legale; Eternal = come Premier senza il controllo di rotazione; Twin Suns = 2 leader con al massimo un aspetto secondario (Eroismo/Malvagità, `Card::secondaryAspect()`) tra i due, 1 base, almeno 80 carte (90 con `JTL24`) e una copia per carta salvo `max_copies`.
- Deploy automatico del branch `new` (piani 11 e 19): un push su `new` lancia prima la suite Pest su GitHub Actions; se passa costruisce l'immagine, la pubblica su `ghcr.io/rickymandich/swudb` e la fa tirare alla VM (vedi "Deploy").
- API REST pubblica di sola lettura (piano 10, `routes/api.php`, prefisso `/api`): ricerca carte, dettaglio carta e dettaglio mazzo pubblico in JSON, con `CardResource` e `DeckResource` (vedi "API pubblica"). Sanctum è installato ma non ancora usato.

**Non ancora implementato / non funzionante**
- Bot Telegram: nessun codice mette ancora in coda `NotifyAdminJob`. I pulsanti di `/search` richiedono il webhook registrato con `callback_query` (vedi "Bot Telegram"). Il prefisso dei messaggi (es. `dev: `) è configurabile con `TELEGRAM_MESSAGE_PREFIX`.
- Import carte (piano 12 completato il 2026-10-27): l'import completo in locale ha elaborato 32 pagine e 3135 carte con 0 problemi e picco di memoria 80 MB; provati anche l'invio di una sola mail con le carte nuove e la ripresa con `cards:scan --page=N`.
- Import carte, lock appeso: il lock di `cards:scan` può restare appeso fino a 3 ore se un worker muore senza che la coda chiami `failed()`; per liberarlo `php artisan cache:forget cards-import:running` (nel container `app`).
- Varianti delle carte (piano 14, `implementationPlan-V-14-variantiCarte.md` e sua correzione): **il codice è applicato** (colonne `original_card_id`, `variant_type` e `variant_code` su `cards`, import a due fasi originali → varianti, scheda con le altre versioni, `DeckGapCalculator` per carta originale, test in `CardVariantsTest` e `DeckGapCalculatorTest`), è in produzione dal 2026-11-25 ed era stato provato in locale (2026-11-15): 10801 carte (3278 originali e 7523 varianti) e 0 errori. Il primo scan aveva dato 1430 errori `Duplicate entry ... cards_expansion_number_unique` sulle varianti, risolti con la migration `2026_11_15_171800` (indice non unico su `(expansion, number)`) e rilanciando `cards:scan --phase=variants`.
- Mazzi (piani 06 e 07, rifiniture aperte; dettaglio in `todo/06-ricostruzioneMazziDominio.md` e `todo/07-ricostruzioneMazziPagine.md`):
  - `'JTL24'` (Data Vault) è scritto a mano nei tre validator (scelta voluta, per ora);
  - import TXT: i nomi nel database sono in italiano, quindi per nome funziona solo con file esportati da questo sito (per nomi inglesi si usa il JSON, che identifica la carta dall'id).
- API pubblica, rifiniture (piano 10, `todo/10-ricostruzioneApiPubblica.md` 11.3): i test sono in `tests/Feature/Api/PublicApiTest.php` (14, tutti verdi dal 2026-10-26: `CardBuilder::aspectOrderKey()` sceglie l'SQL per MariaDB o SQLite); gli endpoint autenticati con token Sanctum non esistono (`User` non ha `HasApiTokens`).
- Pagina iniziale (piano 27): `/` e il vecchio `/dashboard` (solo per i segnalibri) rimandano al catalogo `/carte`; la dashboard e la `welcome` di Breeze non esistono più. Il logo nel menu e il dopo-login portano al catalogo; dopo la registrazione si va alla pagina "verifica la tua email". Il sito resta pubblico e la registrazione aperta.
- Sito in italiano (piano 27): `APP_LOCALE=it` e `APP_FALLBACK_LOCALE=it` in `.env-overrides`. Le frasi delle viste sono già in italiano; quelle inglesi di Breeze (login, profilo, avvisi) sono tradotte in `lang/it.json`; messaggi di validazione, di autenticazione, paginazione ed email del framework vengono da `laravel-lang/lang` e stanno in `lang/it/` e nelle chiavi inglesi di `lang/it.json`, copiati con `php artisan lang:add it` (i file copiati vanno nel commit). Il formato dei mazzi si mostra con `DeckFormat::label()` ("Twin Suns", non `twin_suns`). `tests/Feature/Lang/TranslationsTest.php` fallisce se una frase inglese usata con `__()` non ha traduzione: la frase va aggiunta a `lang/it.json` (se è scritta già in italiano nella vista, all'elenco `ITALIAN_ORIGINALS` del test).
- Titoli e anteprime (piano 27): `<x-app-layout>` e `<x-guest-layout>` accettano `title`, `description` e `image`; `layouts/meta.blade.php` ne ricava `<title>Pagina · Nome sito</title>`, la meta description e i tag Open Graph (`og:image` solo se c'è l'immagine, per la scheda carta). Ogni vista con un layout deve avere `title` (lo controlla `tests/Feature/PageMetaTest.php`). Il nome del sito nel titolo viene da `APP_NAME` del `.env`. Tutte le immagini delle carte hanno `loading="lazy"` (griglie, righe, copertine, dettaglio mazzo, dettaglio carta, anteprime): va aggiunto anche alle nuove. Griglie, righe e copertine usano le miniature (vedi "Miniature delle carte"). Il retro in `cards/show` ha anche `fetchpriority="low"`.
- Nessuno scheduler nel compose di sviluppo (voluto: `cards:scan` si lancia a mano). In produzione `schedule:work` gira come programma di `docker/supervisor/worker.conf` nel container `worker`.

**Ordine delle carte.** Due famiglie di liste. Catalogo e collezione usano l'ordine di default di `CardBuilder` (Leader, Base, poi aspetti, tipo, costo, nome, `legal_date` dell'espansione, numero). Mazzo (dentro i gruppi Unità / Miglioria / Evento e nella sideboard), editor, carte mancanti (pagina e lista da copiare), desideri (pagina e lista), confronto, probabilità di pescata, export TXT/JSON e API dei mazzi usano `App\Enums\CardOrder`, con un toggle (`<x-card-order-toggle>`): **per rotazione** (default: dalla più vecchia, set mescolati nell'ordine di default) o **per espansione** (per `legal_date` dal più vecchio, codice e numero). Si sceglie con `?ordine=rotazione|espansione`, ricordato in sessione (l'API non ha sessione: vale solo il parametro). Fanno eccezione, di proposito, le ristampe (per numero dentro ogni set) e le ultime uscite (prima la data di inserimento).

## Stack

| Livello | Tecnologia |
|---|---|
| Backend | PHP 8.2, Laravel 12 |
| Autenticazione | Laravel Breeze (Blade) con verifica email |
| Permessi | `spatie/laravel-permission` 6.x |
| API | Laravel Sanctum 4.x (installato, token non ancora usati) e API Resources |
| Database | MariaDB 11 |
| Code / cache / sessioni | driver `database` |
| Email | Resend (`resend/resend-php`) |
| Frontend | Blade, Tailwind CSS 4, Alpine.js, Vite 7, BladewindUI (`bladewindui/ui` e `bladewindui/table`, componenti pubblicati in `resources/views/components/bladewind`) |
| Test | Pest 3 |
| Infrastruttura | Docker (php-fpm + nginx + mariadb + worker), Traefik su VM Oracle in produzione |

## Struttura delle cartelle

```
app/
  Console/Commands/ScanCards.php      comando `cards:scan` (mette in coda il job pagina dello scan)
  Console/Commands/UpdateCardPrices.php comando `cards:prices` (prezzi Cardmarket)
  Services/Cardmarket/                abbinamento e importazione dei prezzi (vedi "Prezzi Cardmarket")
  Enums/DeckFormat.php                formato del mazzo (premier, eternal, twin_suns)
  Policies/DeckPolicy.php             view/update/delete dei mazzi
  Notifications/UserInvitationNotification.php email di invito per gli utenti creati da un admin
  Http/Controllers/CardController.php catalogo pubblico (`index` con filtri, `show` con la vista di dettaglio e `newReleases` per le ultime uscite)
  Http/Controllers/CollectionController.php collezione personale (`/collezione`, quantità per carta; `add` somma copie dalla pagina delle carte mancanti; le copie in più fanno scendere i desideri)
  Http/Controllers/WishlistController.php lista desideri (`GET`/`PATCH /desideri`, `POST /desideri/mazzo` dalle carte mancanti, `POST /desideri/completa`)
  Http/Controllers/ProxyController.php proxy dell'utente (`PATCH /proxy`: applica un delta alla quantità, a 0 elimina la riga)
  Http/Controllers/CardLoanController.php prestiti di carte da altri giocatori (`POST /prestiti` somma alla riga dello stesso mazzo, persona e carta, `DELETE /prestiti/{prestito}` la elimina)
  Http/Controllers/DeckController.php mazzi: lista, creazione, vista di sola lettura, deck-building (batch e singolo), ricerca carte (JSON), snapshot di versione, cronologia, export, copia, carte mancanti
  Http/Controllers/DeckImportController.php import di un mazzo da file TXT/JSON o da URL https
  Http/Controllers/Admin/             ExpansionController, SystemErrorController, UserManagementController
  Http/Controllers/Api/               CardController (ricerca e dettaglio carta) e DeckController (dettaglio mazzo pubblico) dell'API JSON
  Http/Controllers/Auth/              controller Breeze
  Http/Controllers/TelegramController.php webhook del bot Telegram (`/scan`, `/search` ad album con pulsanti di pagina)
  Http/Resources/                     CardResource e DeckResource (forma dei JSON dell'API)
  Jobs/ImportCardsFromSwuApiJob.php   import carte dall'API ufficiale SWU
  Jobs/NotifyAdminJob.php             messaggio Telegram alla chat admin (in coda)
  Mail/                               NewCardsEmail, AdminScanReportEmail
  Models/                             Aspect, Card, CardLoan, CardTrait, CollectionCard, Deck, DeckCard, Expansion, ProxyCard, SystemError, Tag, User
  Models/Builders/CardBuilder.php     builder Eloquent di `Card` con ordinamento di default (usato da tutte le liste di carte; si applica solo se la query non ha già un `orderBy`; le relazioni `cards`, `sideboard`, `leaders` e `baseCard` di `Deck` lo chiedono con `withDefaultOrder()`, perché una relazione non passa da `get()`)
  Services/                           CardImageDownloader (immagini carta in storage), CardSearch (filtri catalogo), TelegramService + TelegramActionResult (Telegram), SwuCardMapper (trasforma una stampa della nuova API nei campi del DB), CardScanRun (contatori, lista d'attesa e chiusura dello scan), DeckValidation/ (validator per formato del mazzo e factory), DeckExporter e DeckImporter (export/import dei mazzi), DeckGapCalculator (carte mancanti/presenti rispetto a collezione, proxy e prestiti), WishlistFiller (riempie la lista desideri: da un mazzo, completamento, carte nuove)
bash/                                 script di commit/versionamento/FTP (vedi "Versionamento")
deploy/                               hook di deploy del sito, eseguiti dalla VM: `pre-deploy.sh` (crea `public/build`) e `post-deploy.sh` (`migrate --force`, `queue:restart`, reload di nginx, `cards:thumbnails` in background)
.github/workflows/deploy-unlimiteddb.yml  workflow: test (Pest sul runner), build dell'immagine su ghcr.io e deploy via SSH al push su `new`
database/migrations, seeders          schema e PermissionSeeder
docker/                               entrypoint.sh, nginx/default.conf, mysql/init.sql e init.dev.sql, supervisor/worker.conf, icons/generate-icons.sh
resources/views/                      viste Blade (admin/users, admin/errors, admin/expansions, auth, profile, ...)
routes/web.php, routes/api.php, routes/console.php  rotte web, API e schedulazione
tests/                                test Pest (Feature/Auth, Feature/Cards, Feature/Collection, Feature/Decks, Feature/Jobs, Feature/Services, Feature/Telegram, ProfileTest, ...; helper `makeCard()`/`makeDeck()` in Pest.php)
.agent/rules/*.md                     regole specifiche del progetto (da rispettare sempre)
.env-overrides                        variabili NON sensibili tracciate in Git (versione app)
todo.md                               voci generiche, backlog e indice dell'avanzamento dei piani
todo/NN-*.md                          avanzamento di un singolo implementation plan
implementationPlan-NN-*.md            piani di implementazione numerati, in ordine di esecuzione (indice: implementationPlan-V-ricostruzioneUnlimitedDB.md)
```

## Setup locale

Prerequisiti: Docker Desktop. (PHP/Composer servono solo per lanciare `artisan` fuori da Docker: il progetto
richiede PHP `^8.2`.)

```bash
cp .env.example .env
# imposta APP_KEY nel .env: il container monta il .env in sola lettura, quindi key:generate
# dentro il container non può scriverlo. Genera la chiave con:
#   docker compose -f docker-compose.dev.yml run --rm app php artisan key:generate --show
# e incollala in APP_KEY=
docker compose -f docker-compose.dev.yml up -d --build
docker compose -f docker-compose.dev.yml exec app php artisan migrate --seed
```

Il sito risponde su <http://localhost:66>. Servizi del compose di sviluppo: `app` (php-fpm), `nginx`,
`db` (MariaDB, senza password), `worker` (`queue:work` normale e 3 processi `--queue=scan` per lo scan carte). Tutti con `restart: unless-stopped`.
`app` e `worker` usano la stessa immagine (`image: unlimiteddb:dev`, costruita una volta sola dal servizio `app`):
per ricostruirla `docker compose -f docker-compose.dev.yml build app` oppure `up -d --build`.

`docker-compose.dev.yml` è il compose di **sviluppo**; `docker-compose.yml` è quello di **produzione** (Traefik, rete
esterna `proxy`, host da `SITE_HOST`, worker con `supervisord -c /etc/supervisor/worker.conf`). Anche qui `app` e `worker` condividono un'unica immagine, `ghcr.io/rickymandich/swudb:new`, costruita da GitHub Actions (il servizio `app` mantiene `build: .` solo per build manuali: `docker compose build app`); la VM non compila mai.

**Proxy fidati e link firmati**: in produzione la catena è Traefik (TLS) → nginx (porta 80) → php-fpm. `bootstrap/app.php` chiama `trustProxies(at: '*')` per leggere `X-Forwarded-Proto`/`Host` di Traefik: senza, Laravel vede la richiesta come `http` mentre `URL::forceScheme('https')` (in `production`) firma i link in `https`, e il link di verifica email risponde `403 invalid signature`. In locale (`http://localhost:66`) il link firmato va aperto esattamente come arriva, senza cambiare host o porta; con `MAIL_MAILER=log` lo si trova in `storage/logs/laravel.log`.

`migrate --seed` crea permessi e ruolo `admin` (`PermissionSeeder`) e, se `SEED_ADMIN_EMAIL` e `SEED_ADMIN_PASSWORD` sono
impostate nel `.env`, un utente admin con email già verificata (`DatabaseSeeder`, tramite `config/seed.php`).

### Asset frontend
Gli asset Vite sono compilati nello stage `node-builder` del `Dockerfile` e l'`entrypoint.sh` li copia in
`public/build` a ogni avvio del container `app`: basta `up -d --build` per averli aggiornati.
In alternativa, fuori da Docker: `npm install && npm run dev`.

All'avvio l'entrypoint riassegna a `www-data` `storage/framework`, `storage/logs`, `bootstrap/cache` e le sole cartelle di `storage/app`, non i file (le immagini delle carte sono molte). Un file copiato lì a mano come `root` va sistemato con `chown`.

**Tailwind CSS 4**: non esiste più `tailwind.config.js`, la configurazione sta in `resources/css/app.css` (`@import 'tailwindcss'`, `@plugin`, `@theme`, `@source`) e il plugin PostCSS in `postcss.config.js`. Tailwind individua da solo i file da scansionare partendo dalla radice del progetto (ignorando `.gitignore` e `node_modules`) più i path dichiarati con `@source`. Nello stage `node-builder` del `Dockerfile` ci sono solo `resources/` e `public/`, quindi i path `@source` che puntano altrove vanno resi disponibili lì: oggi le viste di paginazione di Laravel (`vendor/laravel/framework/src/Illuminate/Pagination/resources/views`) sono copiate dallo stage `composer-deps`. Se aggiungi un `@source` su un'altra cartella (es. `app/`), aggiungi anche la relativa `COPY` nello stage `node-builder`. `public/build` è in `.dockerignore` perché Tailwind scansionerebbe i vecchi build e ne manterrebbe le classi.

### Logo e icone del sito
Il logo è la cornice personale, pubblicata su `https://mandich.dev/main-logo.svg`, con dentro il simbolo del sito, `public/icon-mine.svg`. Lo stage `icon-builder` del `Dockerfile`:

1. scarica la cornice (se non ci riesce, o non è valida, usa la copia di riserva `docker/icons/main-logo.svg`);
2. ci inserisce il simbolo con `docker/icons/compose-logo.py`, al posto dell'elemento `id="mx-slot"`;
3. genera le icone con `docker/icons/generate-icons.sh` in `public/build/icons/`: `logo.svg` (logo composto), `apple-touch-icon.png` (180px, sfondo scuro), `android-chrome-192x192.png`, `android-chrome-512x512.png`, `site.webmanifest`; anche le favicon (`favicon-16x16.png`, `favicon-32x32.png`, `favicon.ico`) usano il logo composto.

Viaggiano insieme agli asset Vite (stesso meccanismo di `/opt/build-assets`): dopo aver modificato il simbolo o la cornice basta ricostruire l'immagine (`docker compose -f docker-compose.dev.yml up -d --build`; in locale aggiungere `--build-arg LOGO_CACHEBUST=$(date +%s)` a `docker compose build` per riscaricare solo la cornice). I build arg `LOGO_URL` e `LOGO_CACHEBUST` permettono di cambiare indirizzo e forzare il download.
Logo e icone hanno in coda `?v=<data del file>`, così browser e Cloudflare non tengono la versione vecchia dopo un deploy. I `<link>` stanno in `resources/views/layouts/favicons.blade.php`; nginx serve `/favicon.ico` da `build/icons`. Anche il logo dentro le pagine (`<x-application-logo>`: barra in alto e login) è `build/icons/logo.svg`, quindi in locale serve la build Docker.

### Primo utente admin
Per promuovere un utente registrato al ruolo `admin`:

```bash
docker compose -f docker-compose.dev.yml exec app php artisan tinker
>>> App\Models\User::where('email', 'tua@email')->first()->assignRole('admin');
```

## Variabili d'ambiente

`.env` (non tracciato, contiene i segreti; base: `.env.example`) e `.env-overrides` (tracciato, solo valori non
sensibili). `bootstrap/app.php` carica `.env-overrides` **prima** del `.env`, quindi le sue variabili vincono.

| Variabile | Uso |
|---|---|
| `DB_*` | connessione MariaDB (in Docker `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` sono impostate dal compose) |
| `QUEUE_CONNECTION=database` | le code girano nel worker (default di `.env.example`) |
| `DB_QUEUE_RETRY_AFTER` | secondi dopo i quali la coda `database` riassegna un job non finito (`config/queue.php`, default 90). Deve essere **maggiore** del `$timeout` di `ImportCardsFromSwuApiJob` (600 s): 720 in `.env.example`, nel `.env` locale e in quello della VM |
| `MAIL_MAILER`, `RESEND_API_KEY` | `.env.example` imposta `MAIL_MAILER=log`; per inviare email vere serve `resend` + la chiave (dominio `mandich.dev` verificato su Resend) |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | mittente delle email |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_ADMIN_CHAT_ID`, `TELEGRAM_WEBHOOK_SECRET`, `TELEGRAM_MESSAGE_PREFIX` | lette da `config/services.php`; il job di scan e `/scan` usano `TELEGRAM_ADMIN_CHAT_ID`; `TELEGRAM_WEBHOOK_SECRET` è il `secret_token` registrato con `setWebhook` (solo `A-Z a-z 0-9 _ -`) e deve essere impostato, altrimenti il webhook risponde 403; il prefisso (es. `dev: `) è anteposto a ogni messaggio ed è vuoto di default (tutte e quattro sono in `.env.example`) |
| `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD` | credenziali dell'utente admin creato da `db:seed`, lette tramite `config/seed.php` (sono in `.env.example`, da compilare nel proprio `.env`; senza email e password l'admin non viene creato) |
| `LEGAL_CONTACT_EMAIL`, `LEGAL_CONTROLLER` | contatto e titolare del trattamento mostrati nelle pagine legali (`config/legal.php`, piano 44); il contatto va impostato in produzione |
| `SWU_API_URL`, `SWU_PAGE_LIMIT`, `SWU_SORT` | endpoint, carte per pagina (default 34) e ordinamento (default `-set._order`) della scansione; valori di default già giusti, in `.env.example` commentati (`config/services.php`, chiavi `services.swu.*`) |
| `SWU_VARIANT_IMAGES` | `true` (default) scarica anche le immagini delle varianti durante la fase varianti dell'import; `false` importa solo i dati (`config/services.php`, chiave `services.swu.variant_images`) |
| `CARDMARKET_PRODUCTS_URL`, `CARDMARKET_PRICE_GUIDE_URL` | file pubblici di Cardmarket da cui si leggono prodotti e prezzi; i valori di default sono già giusti (`config/services.php`, chiavi `services.cardmarket.*`) |
| `SITE_HOST` | solo produzione (`docker-compose.yml`): dominio del sito, letto dalla label Traefik `Host(...)`; obbligatoria nel `.env` della VM (senza, il compose non parte). `docker-compose.dev.yml` non la usa |
| `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_PORT` | solo per gli script FTP in `bash/` |
| `APP_VERSION_*` (in `.env-overrides`) | versione dell'app, gestita da `bash/all.sh` |

## Database

Migrazioni in `database/migrations`. Tabelle:

- `users` + tabelle di spatie/permission (ruoli e permessi).
- `expansions`: PK `expansion` (codice, max 10 caratteri); `legal_date`; `rotation` (1 carattere, default `'0'`,
  finestra di rotazione: in formato Premier sono giocabili le ultime due iniziate, e le successive in anteprima); `confirmed` (dati controllati da un
  admin); `group_main_expansion` (auto-riferimento all'espansione principale del gruppo; nullo per i set standalone).
  Il job crea le espansioni nuove con `rotation` = massima rotazione esistente e `legal_date` = data di pubblicazione
  dell'API (valori approssimativi da correggere a mano dalla pagina `/admin/espansioni`).
- `cards`: PK `id` (stringa `"{expansion}{number}"`, es. `JTL256`, generata dal modello `Card`), `swu_id` (stringa nullable **unica**: `id` della stampa nella nuova API, piano 41), `swu_hash` (sha1 dei dati importati: se alla riscansione è identico la carta si salta, piano 42), indice **non unico** su `(expansion, number)` (le varianti hanno lo stesso espansione e numero dell'originale: l'unique, tolto dalla migration `2026_11_15_171800`, ne scartava circa 1400 durante l'import) e `cid`
  univoco (`cardUid` dell'API, chiave di lookup dell'import); FK `expansion` → `expansions.expansion`.
  `front_art_path`/`back_art_path` sono path relativi nel disk `public`. `type` e `rarity` sono enum SQL con i valori **in italiano** dell'API (`Unità`, `Evento`, `Miglioria`, `Leader`, `Base`, ...); `deploy_text` è il testo dell'abilità "Da schierato". `release_date` **non è la data di uscita ufficiale** della carta (nei dati della source of truth era sbagliata per molti set): è la data in cui la carta è stata aggiunta al sito, scritta dal job di import (`Carbon::now()->toDateString()`) solo quando la carta viene creata: le riscansioni successive non la cambiano. La data di uscita ufficiale dell'espansione sta invece in `expansions.legal_date`. Le varianti (piano 14) hanno `original_card_id` (la carta originale, nullo per gli originali), `variant_type` e `variant_code` (dal piano 41 è lo slug dell'API, es. `hyperspace-foil`, colonna da 50 caratteri; prima erano codici numerici come `02`); il loro `id` è `{espansione}{numero}-{cid}`.
- `aspects` + `card_aspect`; `traits` (PK `name`) + `card_trait`: aspetti e tratti normalizzati. Le pivot hanno la colonna `card_id` (PK composta `card_id`+`aspect_id` / `card_id`+`trait_name`); `card_aspect` ha anche `position` (ordine degli aspetti sulla carta, scritto dal job di import).
- `decks` (`user_id`, `name`, `format` premier/eternal/twin_suns, `is_public`, `assembled`, `version`,
  `previous_version_id`; `source_url`, `source_deck_id` (FK su `decks`, nullo se la sorgente è eliminata) e `source_synced_at` per i mazzi importati da link, piano 49; `UNIQUE(user_id, name, version)`) e `deck_cards` (PK `deck_id`+`card_id`, `quantity`), con `deck_sideboard_cards` (stesse colonne) per la sideboard. `tags` (`name`, `slug` unico in minuscolo, `is_default`) e `deck_tag` (PK `deck_id`+`tag_id`, cascade) per i tag dei mazzi (piano 39). Il ruolo Leader/Base non è una colonna:
  si deduce da `cards.type`.
- `collection_cards`: collezione personale, una riga per utente e carta (`UNIQUE(user_id, card_id)`) con `quantity`; la quantità 0 elimina la riga. Ogni versione di una carta (variante compresa) è una carta a sé.
- `wishlist_cards` (piano 32): lista desideri dell'utente, una riga per utente e carta **originale** (`UNIQUE(user_id, card_id)`, FK con cascade su utente e carta) con `quantity` (`unsignedSmallInteger`); la quantità 0 elimina la riga; scende di quante copie di una qualunque versione della carta entrano in collezione.
- `proxy_cards` (piano 21): proxy dell'utente, una riga per utente e carta **originale** (`UNIQUE(user_id, card_id)`) con `quantity` (`unsignedSmallInteger`); la quantità 0 elimina la riga. Una proxy non ha varianti e sopravvive al mazzo.
- `custom_tokens` (piano 53): immagini dei token caricate dagli utenti (`user_id` con cascade, `name`, `image_path` relativo al disk `public`).
- `card_loans` (piano 22): copie che l'utente ha in prestito da altri giocatori, una riga per utente, **mazzo** (`deck_id`, FK con cascade: dal piano 23 un prestito copre solo il suo mazzo; nullo per i vecchi prestiti che nessun mazzo conteneva al momento della migration `2026_12_12_100000`, che non coprono nulla), carta **originale** e persona (`UNIQUE(user_id, deck_id, card_id, lender_name)`, `lender_name` fino a 100 caratteri, nome libero: chi presta non ha bisogno di un account) con `quantity`; non c'è né data né torneo, a fine torneo le righe si cancellano.
- `card_prices` (piano 54): prezzo e abbinamento Cardmarket di ogni stampa (`UNIQUE(card_id, source)`): `name_en`, `product_id`, `finish` (`normal`/`foil`), `match_status` (`auto` certo, `guess` dedotto, `manual` scelto a mano, `unmatched`), `avg7`, `priced_at`. Sta a parte da `cards`: un prezzo non tocca mai la carta né `swu_hash`.
- `cardmarket_products`: copia del catalogo Cardmarket con le ultime medie (`avg7`, `avg7_foil`), riscritta a ogni importazione. `cardmarket_expansions`: id espansione Cardmarket e nostri codici set che ne prendono i prodotti (`set_codes`, in ordine di priorità).
- `system_errors`: `source`, `message`, `stack_trace`, `context` (json), `status` (`open`/`ignored`/`resolved`),
  `resolved_at` (valorizzato solo quando lo stato è `resolved`).
- `jobs`, `failed_jobs`, `cache`, `sessions`: infrastruttura Laravel.
- `personal_access_tokens`: tabella di Sanctum (migration `2026_10_19_093052`), oggi non usata da nessun endpoint.

## Autenticazione e permessi

Registrazione/login con Breeze, email da verificare. Permessi definiti in `PermissionSeeder`:
`cards.import`, `cards.manage`, `decks.manage-any`, `collections.manage-any`, `users.manage`,
`bot.notifications.receive`, `mails.test`, `system.manage-errors`, `log.viewer`, `expansions.manage`. Il ruolo `admin` li ha tutti.
`cards.manage` protegge la gestione dei prezzi (`/admin/prezzi`).

Oggi le rotte ne usano cinque (`users.manage`, `system.manage-errors`, `mails.test`, `expansions.manage`, `cards.manage`); `log.viewer` abilita il link al
Log viewer nel menu utente; `decks.manage-any` è usato da `DeckPolicy` (tramite `Gate::authorize` nel `DeckController`); gli altri sono definiti in vista delle funzionalità future. Con Laravel 12 + spatie 6.x gli alias middleware `role`/`permission`/
`role_or_permission` sono registrati a mano in `bootstrap/app.php`.

## Rotte (`routes/web.php`)

| Rotta | Accesso | Descrizione |
|---|---|---|
| `GET /`, `GET /dashboard` | pubblica | redirect a `/carte` (`/dashboard` resta solo per i vecchi segnalibri) |
| `GET /carte` | pubblica | catalogo carte paginato, filtri GET (`CardSearch`) |
| `GET /privacy`, `GET /cookie`, `GET /note-legali` | pubbliche | privacy policy (GDPR), cookie policy, note legali (`LegalController`, piano 44) |
| `GET /carte/{expansion}/{number}` | pubblica | dettaglio di una stampa (vista `cards.show`; piano 43): l'indirizzo di una variante mostra la variante in primo piano (immagini, espansione e numero, artista, data), mentre mazzi che la usano e desideri restano della carta base; "Altre versioni" elenca come link la base ("Versione base") e le altre varianti |
| `GET /nuove-uscite` | pubblica | carte inserite nel sito dalla data `since` (`gg/mm/aaaa`, su `release_date`), raggruppate per data (vista `cards.new-releases`) |
| `GET /ristampe` | pubblica | carte presenti in più set, per set base (`set`, `solo_base`; vista `cards.reprints`) |
| `GET /collezione/valore` | autenticati, email verificata | quanto vale la collezione, carte più costose, totali per espansione e rarità (`collection.value`, piano 54) |
| `GET /admin/prezzi`, `POST /admin/prezzi/aggiorna`, `PUT /admin/prezzi/{prezzo}`, `PUT /admin/prezzi/espansioni/{id}` | permesso `cards.manage` | stato dell'importazione prezzi, correzione degli abbinamenti, set delle espansioni Cardmarket (`Admin\CardPriceController`) |
| `GET /mazzi` | pubblica | lista dei mazzi pubblici più i propri (`decks.index`) |
| `GET /mazzi/crea`, `POST /mazzi` | login + email verificata | creazione di un mazzo |
| `GET /mazzi/importa`, `POST /mazzi/importa` | login + email verificata | import di un mazzo da file TXT/JSON o da URL https (`decks.import`, `decks.import.store`) |
| `POST /mazzo/modifica/{utente}/{mazzo}/aggiorna` | come `decks.edit` (10 al minuto) | rilegge la sorgente di un mazzo importato da link (`decks.refresh`) |
| `POST /mazzi/copia/{utente}/{mazzo}/{versione?}` | login + email verificata, mazzo visibile (policy `view`) | copia il mazzo come nuovo mazzo privato dell'utente (`decks.copy`) |
| `GET /mazzi/confronto?a=ID&b=ID` | pubblica; ogni mazzo scelto deve essere visibile (policy `view`: id inesistente → 404, privato altrui → 403) | confronto affiancato tra due mazzi o due versioni dello stesso mazzo (`decks.compare`), piano 31 |
| `GET /mazzo/{utente}/{mazzo}/pescate/{versione?}` | pubblica se il mazzo è pubblico, altrimenti proprietario (policy `view`) | probabilità di pescata del mazzo (`decks.draws`), piano 30; parametri `mano` (1–10, default 6) e `pesca` (0–5, default 2). Registrata prima di `decks.show` |
| `GET /mazzo/{utente}/{mazzo}/{versione?}`, `GET /mazzo/{utente}/{mazzo}/versioni` | pubblica se il mazzo è pubblico, altrimenti proprietario (policy `view`) | vista di sola lettura e cronologia versioni (una versione che non è l'ultima è in sola lettura); `GET /mazzo/{utente}/{mazzo}/statistiche/{versione?}` rimanda a `decks.show#statistiche` |
| `/mazzo/modifica/{utente}/{mazzo}`: `GET /`, `PUT /carte`, `POST /carte`, `DELETE /carte/{card}`, `PATCH /assembla`, `POST /versione`, `GET /cerca-carte` (JSON paginato, 60 richieste al minuto) | login + email verificata, proprietario o `decks.manage-any` (policy `update`) | deck-building e azioni sul mazzo |
| `GET /mazzo/{utente}/{mazzo}/esporta/{txt\|json}/{versione?}` | come `decks.show` | download del mazzo in TXT o JSON (`decks.export`) |
| `GET /collezione/set` | login + email verificata | completamento dei set (`collection.sets`), piano 33; `GET /collezione?stato=tutte\|possedute\|mancanti` filtra per stato |
| `GET /desideri`, `PATCH /desideri` | login + email verificata | lista desideri (`wishlist.index`) e modifica di una quantità con un `delta` (`wishlist.adjust`; `card_id` deve essere una carta originale), piano 32 |
| `POST /desideri/mazzo`, `POST /desideri/completa` | login + email verificata (il mazzo deve essere visibile) | desideri dalle carte mancanti (`wishlist.from-deck`, piano 36) e completamento della collezione (`wishlist.fill`, piano 37) |
| `PATCH /profile/wishlist` | login | copie delle carte nuove da desiderare (`profile.wishlist`, piano 38) |
| `GET /mazzo/{utente}/{mazzo}/delta/{versione?}` | login + email verificata, mazzo visibile | carte mancanti/presenti rispetto a collezione, proxy e prestiti di chi guarda (`decks.gap`; `?mostra=mancanti\|presenti\|tutte`) |
| `GET /collezione`, `PATCH /collezione`, `POST /collezione/aggiungi` | login + email verificata | collezione personale, salvataggio delle quantità (`PATCH` sostituisce) e aggiunta di copie (`POST` somma, `collection.add`) |
| `PATCH /proxy` | login + email verificata | aggiunge o toglie proxy di una carta originale con un `delta` da -65535 a 65535, minimo 0 (`proxy.adjust`) |
| `GET /token`, `POST /token`, `DELETE /token/{token}` | login + email verificata; si elimina solo un token proprio (altrimenti 403) | token personali (`tokens.*`), upload limitato a 20 al minuto |
| `POST /prestiti`, `DELETE /prestiti/{prestito}`, `DELETE /prestiti` | login + email verificata (la riga da eliminare deve essere dell'utente, altrimenti 403) | segna copie prese in prestito (`card_id` originale, `lender_name`, `quantity` 1–65535, somma alla riga dello stesso mazzo e persona; `deck_id` obbligatorio e di un mazzo visibile a chi chiede, altrimenti 403) e restituzione di una riga o di tutto ciò che una persona ha prestato per un mazzo (`loans.store`, `loans.destroy`, `loans.destroy-lender`) |
| `/profile` (GET, PATCH, DELETE) | login | profilo utente (Breeze) |
| rotte di `routes/auth.php` | — | login, registrazione, reset password, verifica email (Breeze) |
| `GET /admin/utenti`, `GET /admin/utenti/crea`, `POST /admin/utenti` | `users.manage` | elenco, creazione e invito |
| `GET /admin/utenti/{user}/modifica`, `PUT /admin/utenti/{user}` (ruoli e permessi), `PATCH /admin/utenti/{user}/dati`, `DELETE /admin/utenti/{user}` | `users.manage` | scheda, modifica ed eliminazione |
| `POST /admin/utenti/{user}/password`, `POST` e `PATCH /admin/utenti/{user}/verifica` | `users.manage` (i `POST` 6 al minuto) | reset password, reinvio verifica, verifica manuale |
| `GET /admin/errori` | `system.manage-errors` | lista errori (filtro `?status=`) |
| `GET /admin/errori/{systemError}` | `system.manage-errors` | dettaglio errore |
| `PATCH /admin/errori/{systemError}`, `PATCH /admin/errori/bulk` | `system.manage-errors` | cambio stato singolo / bulk |
| `GET /admin/espansioni`, `PUT /admin/espansioni/{expansion}` | `expansions.manage` | lista espansioni e modifica dei campi curati a mano |
| `GET /render-mail/{type}` | `mails.test` | anteprima email (`new-cards`, `admin-scan-report`) |
| `POST /telegram/webhook` | pubblica, protetta dall'header `X-Telegram-Bot-Api-Secret-Token`; esente da CSRF | webhook del bot Telegram (`TelegramController@handle`, rotta `telegram.webhook`) |

## API pubblica (`routes/api.php`)

API JSON di sola lettura, senza autenticazione, sotto il prefisso `/api`. Tutte le rotte hanno `throttle:60,1` (60 richieste al minuto per IP, poi 429).

| Rotta | Descrizione |
|---|---|
| `GET /api/cards/search` | ricerca carte, 24 per pagina (risposta con `data`, `links`, `meta`; i filtri restano nei link di paginazione) |
| `GET /api/cards/{expansion}/{number}` | dettaglio di una carta (404 se non esiste) |
| `GET /api/decks/{userName}/{deckName}` | ultima versione di un mazzo **pubblico** (404 se il mazzo non esiste o è privato) |

I filtri di `/api/cards/search` sono gli stessi di `/carte` (`CardSearch::FILTER_KEYS`): `nome`, `espansioni[]`, `tipi[]`, `aspetti[]` (id degli aspetti), `tratti[]` (nomi), `costo_min`/`costo_max`, `vita_min`/`vita_max`, `potenza_min`/`potenza_max`, `unique_card` (vuoto, `1` o `0`), e dal piano 28 `testo`, `rarita[]` e `arene[]`. Un parametro con un nome diverso viene ignorato senza errore.

`CardResource` espone `cid` (chiave pubblica stabile; l'`id` interno `{espansione}{numero}` è escluso), `name`, `title`, `type`, `rarity`, `cost`, `power`, `health`, `text`, `expansion`, `number`, `aspects`, `traits`, `front_image` e `back_image` (URL assoluti, `null` se manca l'immagine). `type`, `rarity` e `text` sono nella lingua dell'API ufficiale (italiano; `text` può contenere HTML). `DeckResource` espone `name`, `format`, `is_public`, `version`, `cards` e `sideboard` (le carte come sopra più `quantity`).

**Non ancora implementato**: endpoint autenticati con token Sanctum (piano 10, Step 11.3); i test Pest degli endpoint (14) sono verdi.

## Bot Telegram

Il bot riceve gli update dal webhook `POST /telegram/webhook`. Registrazione una tantum (da terminale, sostituendo token e secret con `TELEGRAM_BOT_TOKEN` e `TELEGRAM_WEBHOOK_SECRET`):

```bash
curl -F "url=https://unlimiteddb.mandich.dev/telegram/webhook" -F "secret_token=IL_TUO_SECRET" -F 'allowed_updates=["message","callback_query"]' https://api.telegram.org/bot<TOKEN>/setWebhook
```

`allowed_updates` deve comprendere `callback_query`, altrimenti i pulsanti di `/search` non arrivano al sito.

Se cambia l'host del sito il webhook va riregistrato. Comandi: `/scan` (solo chat admin) e `/search <nome carta>`.

`/search` cerca per nome tra le sole carte originali, nell'ordine standard del sito:
- nessun risultato: messaggio di avviso;
- un risultato: la foto della carta (il link a `cards.show` se Telegram non riesce a scaricarla, ad esempio in locale);
- più risultati: album con le immagini di 5 carte, poi un messaggio con nomi, link e pulsanti ◀ ▶. Premendo un pulsante la pagina vecchia viene cancellata e arriva quella nuova. Testo cercato, pagina e id dei messaggi stanno in cache per 7 giorni (`telegram_search:{codice}`); il `callback_data` porta solo codice e pagina (limite di Telegram: 64 byte); un lock evita i doppi tocchi. Le carte senza immagine compaiono solo nell'elenco.

## Scansione carte

1. `routes/console.php` schedula `cards:scan --auto` **ogni giorno alle 00:00** (serve uno scheduler che giri). Con `--auto` il **lunedì** lo scan parte sempre; negli altri giorni parte solo se l'ultimo scan concluso ha salvato carte nuove o cambiate (`CardScanRun::LAST_PROCESSED_KEY`, scritta da `finish()` in cache per sempre), così durante gli spoiler di un set si scansiona ogni giorno e nel resto del tempo una volta a settimana, senza calendario da aggiornare. Se uno scan è ancora in corso (lock `cards-import:running`) il controllo salta. Non c'è un tetto ai giorni di fila: se l'API risultasse "cambiata" a ogni scan per un difetto, `php artisan cache:clear` riporta al solo lunedì (senza la chiave nessuno scan extra). `cards:scan` senza `--auto` parte sempre.
2. `cards:scan` (nessuna opzione dal piano 42) mette in coda il job pagina `ImportCardsFromSwuApiJob` sulla coda **`scan`**. Per riprendere uno scan interrotto basta rilanciarlo: le carte già salvate e invariate vengono saltate (impronta `cards.swu_hash`), il riepilogo finale conta come nuove le carte create dall'avvio del primo scan non concluso.
3. Lo scan (piano 42, `analisi-scanVeloce.md`) usa **tre tipi di job**, tutti sulla coda `scan`, servita da un gruppo di worker dedicato (`laravel-scan-worker` in `docker/supervisor/worker.conf`, `numprocs=3`; in sviluppo il worker legge `scan,default`), così mail e notifiche della coda normale non restano dietro migliaia di job:
   - **Pagina** (`ImportCardsFromSwuApiJob($page, $runId)`): interroga l'API nuova `https://back.starwarsunlimited.com/api/card-database/cards` (piano 41; la vecchia `admin.starwarsunlimited.com/api/card-list` è stata disattivata) con `locale=it`, `page`, `limit` = `SWU_PAGE_LIMIT` (34), `sort` = `SWU_SORT` (`-set._order`, ordine fisso: senza, una carta può saltare o ripetersi tra una pagina e l'altra) e `filters[printingType]=all` (l'API accetta solo `default` e `all`: con `standard`, `reprint` o `variant` risponde 200 ma con 0 carte, verificato con `curl` il 2026-12-19). La risposta ha tre gruppi (`leaders`, `bases`, `other`) con la stessa `page` ma pagine totali indipendenti: lo scan dura quanto il più lungo. Ogni documento è **una stampa** con un blocco `card` annidato; `SwuCardMapper` (`app/Services/`) lo trasforma nei campi del DB (UID a 10 cifre, testo senza il contenitore `payload-richtext`, artista dalla stampa predefinita, testo "Da schierato" da `card.reverse`, immagini `w400` WebP; se un leader ha `reverse` ma l'API non ne collega l'immagine, il retro è ricavato dal nome del fronte, `a`→`b` e `L`→`N` nel codice, es. SEC "DJ"). La pagina 1 accoda tutte le altre (si scaricano in parallelo). Ogni pagina confronta l'impronta (sha1 dei dati mappati) con `cards.swu_hash` in una sola query e **salta le carte invariate** (accodando solo l'immagine, se manca), crea sotto lock espansioni, aspetti e tratti che servono (più worker che li creano insieme si pesterebbero) e accoda un `ImportCardJob` per ogni carta nuova o cambiata. Nel log di ogni pagina ci sono i tempi (`scarica_s`, `smista_s`). Ogni pagina ha 4 tentativi (`$backoff` 30, 90 e 240 s); se li esaurisce, `failed()` salva un `SystemError`, avvisa su Telegram e libera il lock. Un errore dell'API (anche 5xx) è un'eccezione, non un `break`.
   - **Carta** (`ImportCardJob($runId, $data)`): riceve i dati già mappati (non il documento grezzo), salva carta, aspetti e tratti e accoda le immagini. Un errore diventa un `SystemError` e non ferma gli altri.
   - **Immagine** (`DownloadCardImageJob`): un job per lato, 5 tentativi con attese crescenti (30, 120, 300, 900 s); se falliscono tutti si salva un `SystemError` e il prossimo scan riprova (una carta invariata senza immagine viene comunque ritentata).
   Il coordinamento sta in `CardScanRun` (`app/Services/`): contatori atomici in cache (`pending`, `processed`, `changed`, `unchanged`, `pages_done`), lista d'attesa delle varianti (una chiave di cache per pagina, `waiting:{pagina}`, senza lock né lista condivisa: con la tabella `cards` vuota le varianti aspettano quasi tutte, e una lista unica rallentava a ogni pagina e mandava in timeout il lock; a fine scan `advance()` accoda un `QueueWaitingVariantsJob` per ogni pagina con varianti in attesa, e ognuno accoda le carte della propria pagina: un solo job che ne accodava migliaia superava il timeout e bloccava lo scan con `pending` > 0; `failed()` dei job carta e pagina conta il job come finito, così lo scan si chiude anche se un job muore) e `advance()`, chiamata a ogni fine pagina o carta: quando tutte le pagine e le carte sono finite accoda le varianti in attesa e, quando anche quelle sono finite, chiude lo scan (`finish()`: riepilogo Telegram, desideri, mail). Un solo scan alla volta (lock in cache `cards-import:running`, scadenza 3 ore). Il primo job invia il messaggio di avanzamento alla chat admin Telegram (tramite `TelegramService`, prefisso opzionale `TELEGRAM_MESSAGE_PREFIX`), modificato da `CardScanRun::reportProgress()`, chiamata da job pagina e job carta ma **al massimo una volta ogni 10 secondi** in totale (una sola chiave di cache condivisa, quindi il numero di job non conta; dopo un errore di Telegram si aspetta un minuto). Il testo mostra tempo trascorso, fase (scarico pagine, salvataggio carte, varianti in attesa dell'originale), pagine, carte salvate e invariate, carte da salvare e job ancora nella coda `scan`: cambia a ogni aggiornamento, così Telegram non risponde "message is not modified" e si vede che lo scan lavora anche dopo l'ultima pagina.
4. Le eccezioni su una carta (es. download immagine fallito) vengono salvate in `system_errors` (con `source_url` e `side` per le immagini) e lo scan va avanti. Le carte nuove e gli errori dello scan non si tengono in memoria: a fine scan (ultima pagina) si ricavano dal database (`created_at` >= avvio dello scan). Il messaggio Telegram finale riporta carte elaborate, nuove e problemi. A fine scan le carte nuove entrano nella lista desideri di chi l'ha chiesto (vedi "Lista desideri", piano 38) e poi partono le email `NewCardsEmail` (a tutti gli utenti, se ci sono nuove
   carte; l'elenco è limitato a 100 carte, poi "…e altre N") e `AdminScanReportEmail` (agli utenti con ruolo `admin`, se ci sono errori; al massimo gli ultimi 50, con il totale e il link alla gestione errori). Un lato dell'immagine assente nell'API è solo loggato (`Log::debug`); un `SystemError` nasce solo se l'URL
   c'è ma il download fallisce.
5. Eccezione hardcoded nel job: la carta JTL #256 ha `max_copies` = 15.
6. `release_date` è la data dello scan in cui la carta è stata creata (data di inserimento nel sito), non quella di uscita ufficiale, e non cambia nelle riscansioni: al primo import tutte le carte hanno quindi la stessa data. Per questo la mail `NewCardsEmail` ordina le carte per `release_date` crescente, poi `legal_date` dell'espansione decrescente, poi codice espansione, poi l'ordinamento di default di `CardBuilder`.

7. Varianti (piani 14, 41 e 42): una sola passata sull'API con filtro `all`; una stampa con `printingType.slug = variant` viene salvata con `original_card_id` (trovato tramite `card.defaultCardPrinting.legacyUid`, poi `card.cardUID`), `variant_type` e `variant_code` (lo slug dell'API, es. `hyperspace-foil`; colonna da 50 caratteri, prima erano codici numerici come `02`); se la carta originale è già a DB la variante parte subito, altrimenti aspetta in una lista (`CardScanRun`) e parte quando tutte le altre carte sono finite; se l'originale non si trova nemmeno allora è un `SystemError`. L'`id` della variante ha il suffisso `-{cid}`, così non collide con quello dell'originale. Le carte nuove prendono l'espansione dal codice `set.code` dell'API (es. `ASHWP`, `G26`, `HMWWP`; il vecchio `resolveExpansionCode()` non esiste più); le carte già a DB **tengono la loro espansione** (da essa dipende l'`id`, usato da mazzi, collezione e desideri). `createExpansionIfMissing()` crea l'espansione con `legal_date` = `set.releaseDate` (o oggi), `confirmed = false` e `group_main_expansion` = set principale (regex `SOR|SHD|TWI|JTL|LOF|SEC|LAW|HMW|ASH`, solo se quel set esiste già). Con `SWU_VARIANT_IMAGES=false` le varianti non scaricano le immagini (stima del piano 14: circa 1,5 GB per circa 7500 varianti).
   Identità delle carte (piano 41): `cards.swu_id` = `id` della stampa nella nuova API; `cid` resta il vecchio `cardUid` (= `legacyUid` dell'API, portato a 10 cifre: l'API a volte perde lo zero iniziale) e serve ad abbinare le carte già a DB, che ricevono `swu_id` alla prima scansione. Le stampe senza `legacyUid` (carte nuove) usano come `cid` gli ultimi 10 caratteri dell'`id`. Se lo stesso `legacyUid` è già legato a un'altra stampa si crea una carta nuova. Gli aspetti nuovi sono creati con `firstOrCreate` (colore di partenza per slug, altrimenti `#808080`, `order` = massimo + 1); quelli già a DB non si toccano. A fine scan il riepilogo Telegram dice quante carte già presenti hanno cambiato nome, rarità o testi (null e stringa vuota, spazi ai bordi e `<p></p>` vuoti non contano; ogni cambiamento vero è scritto nel log a livello info con il valore prima e dopo) e avvisa se le stampe ricevute non coincidono con le attese dell'API.

8. Pagine e carte non si accodano due volte (piani 15 e 42): la pagina 1 accoda le altre con `Cache::add` atomica (chiave `cards-import:{runId}:page-queued:{pagina}`) e ogni pagina conta come finita una volta sola (`page-done:{pagina}`), anche se la coda la riassegna mentre girava ancora. Il 2026-11-25 sulla VM una pagina ha impiegato 329 s, oltre il `retry_after` di 300: la coda l'ha riassegnata mentre girava ancora e da lì sono partite due catene in parallelo (circa 2000 errori `Duplicate entry`, dati comunque completi). Ora `$timeout` e `--timeout` sono 600 s, `DB_QUEUE_RETRY_AFTER` 720 e l'immagine include `pcntl`, senza il quale il timeout non veniva applicato.

Lancio manuale: `docker compose -f docker-compose.dev.yml exec app php artisan cards:scan`.

## Prezzi Cardmarket

Il prezzo mostrato è l'**AVG7** (media delle vendite degli ultimi 7 giorni), senza storico, uno per stampa. Se Cardmarket non dà un valore resta l'ultimo valido.

**Importazione** (`CardmarketPriceUpdater`): `routes/console.php` schedula `cards:prices` ogni giorno alle 05:00; lo stesso lavoro parte dal pulsante "Aggiorna adesso" (`UpdateCardPricesJob`, coda `default`). A mano: `php artisan cards:prices` (`--rematch` rifà tutti gli abbinamenti non manuali). **Dopo il primo deploy** lanciarlo una volta, altrimenti non compare nessun prezzo fino alle 05:00.

1. scarica il catalogo prodotti e il price guide di Star Wars Unlimited (gioco 21, file pubblici); se sono vuoti o dimezzati non cambia niente e salva un `SystemError`
2. per le carte nuove legge il nome inglese dall'API ufficiale (`locale=en`): l'import carte salva quelli italiani. Sono centinaia di pagine (la prima volta richiede diversi minuti): i nomi si salvano pagina per pagina, il job del pulsante si ferma dopo 6 minuti e ne accoda un altro che riprende (`cardmarket:names-page` in cache), e finché mancano nomi non si abbina niente. Dopo ogni pagina serve `gc_collect_cycles()`: senza, le risposte HTTP restano in memoria fino a superare il limite di PHP
3. abbina le carte senza prodotto (`CardmarketMatcher`, PHP puro)
4. copia le medie nelle righe di `card_prices`

**Abbinamento.** Il catalogo Cardmarket ha solo nome inglese, id prodotto e id espansione (niente numero né variante). Si abbina per nome, dentro le espansioni compatibili col set (`cardmarket_expansions`), mettendo in fila i prodotti per id e le nostre carte per numero. `auto` se il candidato è uno solo, `guess` se è scelto per ordine, altrimenti la carta resta `unmatched`. I `guess` vanno controllati da `/admin/prezzi`; una scelta fatta lì (`manual`) non viene più toccata. Le foil (slug con `foil`, `showcase` o `serialized`) leggono la colonna foil. Un'espansione Cardmarket nuova compare in fondo alla pagina admin senza set: se nessun set è indicato l'abbinamento la deduce dai nomi (sempre `guess`).

**Nelle pagine.** Catalogo, collezione e scheda carta mostrano il prezzo della stampa; mazzo e carte mancanti usano la **versione meno cara** di ogni carta (`PriceBook`); il valore della collezione conta ogni copia al prezzo della sua versione (`CollectionValue`). Il prezzo non distingue la lingua della carta.

Da verificare: i termini d'uso di Cardmarket per ripubblicare i prezzi.

## Immagini delle carte

Salvate nel disk `public` (`storage/app/public/cards/{expansion}/{number}-front|back.{ext}`, ignorate da Git).
Niente `storage:link` in Docker: nginx le serve con l'alias `/storage/` (`docker/nginx/default.conf`) e
`./storage/app/public` è montato nel servizio `nginx` del compose di sviluppo (in produzione, secondo `todo.md`, idem).
`storage/app/public/*` è in `.dockerignore`: le immagini non vengono copiate nell'immagine Docker (né in dev né in prod), perché `./storage` è già montato come volume su `/var/www/html/storage` in `app` e `worker` e il contenuto dell'immagine sarebbe comunque nascosto dal volume; copiarle farebbe solo occupare spazio.

## Test

I test si lanciano **dal computer locale**, non nel container: l'immagine Docker installa le dipendenze con
`composer install --no-dev`, quindi Pest non c'è.

```bash
composer test
# oppure: php artisan test
```

I test girano anche su GitHub Actions a ogni push su `new` (job `test` di `.github/workflows/deploy-unlimiteddb.yml`, piano 19): se la suite fallisce, `build` e `deploy` non partono e il sito resta sulla versione precedente. Sul runner (PHP 8.2, Node 20, `.env` copiato da `.env.example`, `npm run build` per il manifest di Vite, `LOG_CHANNEL=null`) i test sono gli stessi di `composer test`; `phpunit.xml` forza SQLite in memoria, quindi non servono MariaDB né segreti.

Sui **branch di lavoro `new-{obiettivo}`** (convenzione del progetto, con il trattino perché `new/...` non è possibile con il branch `new` già esistente: i branch `spring`, `laravel` e `php` sono progetti diversi, senza storia in comune) la suite gira da sola a ogni push con `.github/workflows/test.yml`: stessi passi del job `test` del deploy (PHP 8.2, Node 20, `.env.example`, `npm run build`, `composer test`) ma senza build dell'immagine né deploy, così i problemi si vedono subito, prima di portare le modifiche su `new`. Un push nuovo sullo stesso branch annulla l'esecuzione ancora in corso. Su `new` la suite gira già come job `test` di `deploy-unlimiteddb.yml`, quindi non si ripete. I due workflow ripetono gli stessi passi: se cambiano (versioni di PHP/Node, estensioni, preparazione dell'ambiente) vanno aggiornati tutti e due.

Su Windows, se si redirige l'output in un file non usare `:` nel nome (`> test_2026-10-04_09-18.log`): il `:` crea un
alternate data stream NTFS e il file principale resta vuoto.

Framework: Pest. Ci sono i test di autenticazione/profilo di Breeze, `tests/Feature/Decks/DeckSideboardTest.php` (sideboard), `tests/Feature/Services/TelegramServiceTest.php`, `tests/Feature/Services/CardSearchTest.php` (filtri del catalogo, compresi testo, rarità, arena e nome nel sottotitolo), `tests/Feature/Decks/DeckListFilterTest.php` (filtri della lista mazzi), `tests/Feature/Cards/CardUsageTest.php` (mazzi che usano una carta), `tests/Feature/Services/DrawProbabilityTest.php` (valori esatti del calcolo) e `tests/Feature/Decks/DeckDrawsTest.php` (pagina delle pescate), `tests/Feature/Services/DeckComparerTest.php` e `tests/Feature/Decks/DeckCompareTest.php` (confronto tra mazzi), `tests/Feature/Wishlist/WishlistTest.php` e `tests/Feature/Services/WishlistFillerTest.php` (lista desideri e suo riempimento; i test dei desideri che scendono con la collezione sono in `CollectionTest`, quelli delle carte nuove in `ProfileTest`, `RegistrationTest` e nei test del job), `tests/Feature/Services/SetCompletionTest.php` (completamento dei set; stato e pagina dei set sono in `CollectionTest`)
`tests/Feature/Jobs/ImportCardsFromSwuApiJobTest.php` per il job di import e `tests/Feature/Services/SwuCardMapperTest.php` per il mapper (entrambi usano `tests/Fixtures/swu-new-api.json`: 6 stampe vere della nuova API; `/examples` è ignorata da Git, per questo la fixture sta in `tests/Fixtures/`) e, per i mazzi, `tests/Feature/Decks/DeckPagesTest.php`, `tests/Feature/Decks/DeckStatisticsTest.php`, `tests/Feature/Services/DeckExporterTest.php` e `tests/Feature/Services/DeckImporterTest.php` (helper `makeCard()` e `makeDeck()` in `tests/Pest.php`). La gestione dei mazzi (piano 26) ha `tests/Feature/Decks/DeckManagementTest.php`. I validator di formato hanno `tests/Feature/Decks/DeckValidationTest.php`, la collezione `tests/Feature/Collection/CollectionTest.php`, le proxy `tests/Feature/Proxy/ProxyTest.php`, i prestiti `tests/Feature/Loans/CardLoanTest.php` (helper `makeLoan()` in `tests/Pest.php`), la pagina delle carte mancanti con acquisti, proxy e prestiti `tests/Feature/Decks/DeckGapTest.php`, il webhook del bot `tests/Feature/Telegram/TelegramWebhookTest.php`; `DeckGapCalculator`, le varianti e `/nuove-uscite` hanno `DeckGapCalculatorTest`, `CardVariantsTest` e `NewReleasesTest`. I test non mandano mai messaggi Telegram veri (le richieste sono simulate con `Http::fake`); l'unica eccezione è la prova dal vivo di `TelegramServiceTest`, saltata di default: con `TELEGRAM_LIVE_TEST=1` invia un messaggio alla chat del `.env` e lo cancella sempre con `deleteMessage`, anche se il test fallisce. Da `cmd.exe`: `set TELEGRAM_LIVE_TEST=1 && php artisan test --filter="messaggio vero"`; da bash o zsh: `TELEGRAM_LIVE_TEST=1 php artisan test --filter="messaggio vero"` (senza `&&`: con `&&` la variabile non arriva a `php` e il test resta saltato). L'API pubblica ha `tests/Feature/Api/PublicApiTest.php` (14 test, tutti verdi) e la gestione utenti `tests/Feature/Admin/UserManagementTest.php`. L'`ExampleTest` di Breeze si aspetta il redirect di `/` e `/dashboard` a `/carte`; la lingua ha `tests/Feature/Lang/TranslationsTest.php`, titoli e immagini pigre `tests/Feature/PageMetaTest.php`.

**Esecuzione del 2026-12-16 (ambiente cloud, PHP 8.3, branch `new-wishlist`, dopo i piani 34–38): 431 passati, 1 saltato, nessun fallito (1444 asserzioni)**.

**Esecuzione del 2026-12-16 (GitHub Actions, branch `sviluppo`, dopo i piani 28–33): 407 passati, 1 saltato, nessun fallito (1367 asserzioni)**.

**Esecuzione del 2026-12-11 (da host, output in `test.log`, dopo i piani 20–22): 260 passati, 1 saltato, nessun fallito (784 asserzioni)**.

**Esecuzione del 2026-12-10 (dopo i piani 16–18): 191 passati, 1 saltato, nessun fallito (576 asserzioni)**, in un ambiente Linux con PHP 8.3 partendo dal branch `new` del 2026-11-26; da rilanciare sul computer di sviluppo.

**Esecuzione del 2026-11-15 (15:52, da host, output in `test.log`, dopo le modifiche del giorno al codice: ordine della mail `NewCardsEmail`, paginazione di `/nuove-uscite`, `release_date` scritta solo alla creazione): 134 passati, nessun fallito (413 asserzioni)**, come il 2026-10-29. **Esecuzione precedente (2026-11-26 alle 13:12, da host, output in `test.log`): 144 passati, 1 saltato (la prova dal vivo di Telegram), nessun fallito (440 asserzioni)**. Comprende i test scritti il 2026-11-24 e 2026-11-25: `NewReleasesTest`, `release_date` invariata alla seconda scansione, una sola catena di job nell'import e `deleteMessage` senza id. Storico 2026-10-27 (dopo gli Step 1–4 e 6 del piano 12): 122 passati (388 asserzioni). I 4 test di `ImportCardsFromSwuApiJobTest` che erano rossi sono tornati verdi (ruolo `admin` assente, mail admin accodata) e ci sono 7 test nuovi (ripresa con `--page`, lock, errore 5xx, `failed()`, tetto della mail, seconda scansione, report con totale).

Storico: il 2026-10-26 erano 111 passati e 4 falliti (371 asserzioni), tutti nel job di import; il 2026-10-23 erano 30 falliti e 85 passati, 26 dei quali per `CardBuilder::applyDefaultOrder()` (SQL solo MariaDB, `near "ORDER"` su SQLite), risolti con lo Step 11.5.8 del piano 10. Il 2026-10-04: 29 passati, 5 falliti.

## Deploy

Il branch `new` gira sulla VM Oracle (infrastruttura Docker + Traefik dei siti `*.mandich.dev`, host
`unlimiteddb.mandich.dev`, cartella `~/sites/unlimiteddb`) e si deploya da solo: un push su `new` avvia
`.github/workflows/deploy-unlimiteddb.yml` (un solo deploy alla volta). Un push che modifica **solo file `.md`** non avvia nulla (`paths-ignore`, anche in `test.yml`): se il push contiene anche un solo altro file, il workflow parte normalmente. Il workflow ha tre job in sequenza:

1. `test`: lancia la suite Pest sul runner di GitHub (`composer test`, vedi "Test"). Sta fuori dal `Dockerfile` perché l'immagine installa solo le dipendenze di produzione (`composer install --no-dev`) e Pest non c'è. Se un test fallisce, i due job successivi risultano "skipped": su ghcr.io `:new` resta quello vecchio e la VM non esegue `deploy-image.sh`, quindi niente `git pull`, niente `docker pull`, niente migrazioni. Il commit con i test rossi arriva comunque sul branch `new` su GitHub (il blocco è sul deploy, non sul push); la VM si allinea al primo push successivo con la suite verde. Non intercetta i guasti a runtime sulla VM: per quelli c'è il rollback con il tag `sha-<commit>`;
2. `build`: costruisce l'immagine su GitHub (linux/amd64, con cache) e la pubblica su `ghcr.io/rickymandich/swudb` con i tag `new` e `sha-<commit>`;
3. `deploy`: via SSH lancia sulla VM lo script generico `~/scripts/deploy-image.sh unlimiteddb new`. La chiave SSH ha un *forced command* in `~/.ssh/authorized_keys`: può lanciare solo quel comando.

`deploy-image.sh` (fuori dalla repo, in `~/scripts/`, uguale per tutti i siti della VM e senza nulla di specifico di un sito) fa `git pull --ff-only`, esegue `deploy/pre-deploy.sh`, scarica con `docker pull` le sole immagini `ghcr.io/*` del compose (non `nginx` né `mariadb`), `docker compose up -d --no-build --wait`, esegue `deploy/post-deploy.sh` e libera le immagini inutilizzate. Si ferma se il checkout sulla VM ha modifiche locali ai file tracciati. Le parti specifiche del sito stanno nella repo, negli hook `deploy/`: `post-deploy.sh` lancia `migrate --force`, `queue:restart` e il reload di nginx (il `git pull` cambia `docker/nginx/default.conf` ma nginx non lo rilegge da solo).

Secret GitHub richiesti: `SSH_HOST`, `SSH_USER`, `SSH_PRIVATE_KEY_UNLIMITEDDB` (la chiave della vecchia action, `SSH_PRIVATE_KEY`, non va toccata). Se il pacchetto ghcr è privato la VM deve aver fatto una volta `docker login ghcr.io` con un token `read:packages`. La pipeline "merge sul branch `laravel`" riguarda la vecchia SWUDB e resta separata.

Rollback (provato): sulla VM `docker pull ghcr.io/rickymandich/swudb:sha-<COMMIT>`, `docker tag` di quell'immagine come `:new`, `docker compose up -d --no-build`; le migrazioni già eseguite non si annullano da sole. Il prossimo push su `new` ripristina `:new` all'ultima build.

La messa in produzione (piano 13, `implementationPlan-V-13-ricostruzioneDeploy.md`, cutover del 2026-11-25) ha scambiato gli ambienti: questo sito è `unlimiteddb.mandich.dev`, la vecchia SWUDB sta su `unlimiteddb-old.mandich.dev` (tenuta per legacy). In produzione c'è anche il
servizio `worker`; l'utente MySQL deve essere autorizzato sulla subnet dei container (`laravel@172.22.0.%`, vedi
`docker/mysql/init.sql`), non su un IP singolo.

## Versionamento e script

La versione sta in `.env-overrides` (`APP_VERSION_PRIMARY/SECONDARY/TERTIARY`). Script in `bash/`:

| Script | Cosa fa |
|---|---|
| `bash/all.sh` | incrementa la versione e chiama `cmt.sh`. `-v` major (resetta minor e patch), `-p` minor (resetta patch), senza opzioni incrementa la patch; `-n` non fa `git add .`; `-m "msg"` messaggio aggiuntivo |
| `bash/cmt.sh` | `git add .` + commit `aggiornamento <data> [<versione>]` + push |
| `bash/pull.sh` | `git pull` e mostra l'ultimo commit |
| `bash/ftp.sh` | carica via FTP (credenziali `FTP_*` dal `.env`) tutti i file del progetto |
| `bash/onlyFtpOfLastCmt.sh`, `bash/onlyFtpOfCmtById.sh <id>` | come `ftp.sh` ma solo per i file dell'ultimo commit / di un commit |

## Convenzioni di sviluppo

- **Non modificare mai** i file dei framework/dipendenze (`vendor/`, `node_modules/`, ecc.).
- Leggere e rispettare le regole in `.agent/rules/*.md`. Dal 2026-11-15 la cartella è vuota: la vecchia regola `main.md` (l'agente non modifica il codice, scrive solo gli
  implementation plan) è stata tolta, quindi l'agente può modificare anche il codice; restano valide le altre convenzioni qui sotto.
- Flusso di lavoro per ogni modifica non banale:
  1. analisi e pianificazione;
  2. piano nella radice come `implementationPlan-{changeToBeDone}.md`, con ogni step spiegato in dettaglio
     operativo (comandi esatti, codice, file da creare); i piani della ricostruzione sono numerati
     (`implementationPlan-NN-...md`) nell'ordine in cui vanno eseguiti;
  3. esecuzione del piano;
  4. rinomina in `implementationPlan-V-{changeToBeDone}.md` per segnarlo come completato
     (per i piani numerati `implementationPlan-V-NN-...md`; i file `*.pdf` sono in `.gitignore`, quelli `implementationPlan-V-*.md` si committano).
  Per modifiche molto piccole il piano non serve.
- Tenere aggiornato il todo a specchio di ogni modifica: l'avanzamento di un piano va in `todo/NN-nome.md` (stessi numeri di step, con la riga nell'indice di `todo.md`), tutto il resto in `todo.md`.
- **Il README va di pari passo con il codice effettivamente implementato**, non con quello solo pianificato: si
  aggiorna quando una funzionalità è davvero nel codice, e ciò che è pianificato ma assente si segnala come tale
  in "Non ancora implementato".
- Viste Blade: layout `x-app-layout` / `x-guest-layout`, riuso dei componenti Breeze, componenti Bladewind (`<x-bladewind.*>`) per i widget che Breeze non ha, stile Tailwind
  (dettagli nella sezione "Convenzioni per le view" di `implementationPlan-V-ricostruzioneUnlimitedDB.md`).
- **Dark Mode e Pallette UI**: l'app supporta la dark mode tramite la classe `dark:` di Tailwind. La pallette da mantenere coerente è:
  - Sfondo primario: `bg-gray-100` / `dark:bg-gray-900`
  - Sfondo secondario (card, header, nav): `bg-white` / `dark:bg-gray-800`
  - Testo principale: `text-gray-800` o `text-gray-900` / `dark:text-gray-100` o `dark:text-gray-200`
  - Testo secondario: `text-gray-500` / `dark:text-gray-400`
  - Bordi: `border-gray-200` / `dark:border-gray-700`
  - Componenti Bladewind: non seguono da soli la palette del progetto, quindi passare esplicitamente le classi `dark:` (es. `class="bg-white dark:bg-gray-800"` su `<x-bladewind.card>`)
  - Colori Aspetti: sono fissi a DB e non variano col tema (Vigilanza #4073d4, Eroismo #ffffff, Offensiva #d30808, Malvagità #000000, Autorità #0b992d, Astuzia #eb9f1c).

## Miniature delle carte

- `App\Services\CardThumbnails` crea in `storage/app/public/thumbs/cards/...` una copia WebP (lato lungo 420 px) di ogni immagine. Nelle viste usare `CardThumbnails::url($card->front_art_path)` dove l'immagine è piccola: finché la miniatura non esiste restituisce l'originale.
- Scheda carta, anteprima ingrandita, API pubblica e bot Telegram usano gli originali.
- Vengono create da `CardImageDownloader` durante lo scan; per quelle mancanti `php artisan cards:thumbnails` (`--force` le rifà tutte). In produzione lo lancia `deploy/post-deploy.sh`.
- Avanzamento (piano 48): se c'è almeno una miniatura da fare, il comando scrive una riga di log per immagine (`Miniatura 12/340 (3%): cards/...`) e manda alla chat admin di Telegram un messaggio, modificato al massimo ogni 10 secondi (percentuale totale, espansione in corso), sostituito alla fine dal riepilogo. Le miniature create durante lo scan non hanno messaggi propri.
- Serve GD con supporto WebP (nel `Dockerfile`).
- nginx dà a `/storage/` una scadenza di 30 giorni: un'immagine sostituita con lo stesso nome può restare vecchia nel browser per quel periodo.

## Test, build e notifiche

- Il workflow di deploy esegue in ordine `test` (`composer test` su PHP 8.2), `build` e `deploy`: se un passo fallisce i successivi non partono.
- `test` e `build` mandano su Telegram inizio, successo ed errore con `.github/notify.sh`. Servono i secret della repo `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID` (senza, i messaggi vengono saltati).
- Le notifiche del deploy (inizio, riuscito, fallito con vecchia versione online, sito down) le manda `~/scripts/deploy-image.sh` sul server, che legge `~/scripts/telegram.env`.

### Seguire il workflow dal terminale

Dopo il push `bash/all.sh` lancia `bash/watch-run.sh`: mostra l'avanzamento di job e step e, quando un job finisce, il suo log (GitHub non fornisce i log in diretta). Esce con errore se il workflow fallisce; Ctrl+C smette di seguirlo senza fermare il deploy. Si può lanciare anche da solo. Serve `gh` autenticato (`gh auth login`); se manca, il commit e il push avvengono comunque.

### Quando il deploy viene saltato

- Push di soli file `.md`: il workflow non parte.
- Solo `bash/*.sh`, `.github/` o il numero di versione in `.env-overrides` (oltre ai `.md`): girano i test, ma non build e deploy. Lo decide `.github/needs-deploy.sh`, confrontando con l'ultimo deploy riuscito.
- Di conseguenza una modifica al workflow che cambia la build ha effetto al primo deploy: per farlo subito, Actions → workflow di deploy → «Run workflow».
