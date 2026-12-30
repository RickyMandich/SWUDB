# Implementation Plan — Ricostruzione UnlimitedDB (indice)

> ✅ **Completato (2026-12-11):** tutti i piani numerati (00–18) sono chiusi. Il file resta come riferimento per schema del database, convenzioni delle viste e backlog.

> Il piano unico è stato diviso in parti **numerate nell'ordine in cui vanno eseguite**. Questo file è l'indice e raccoglie i riferimenti comuni a tutte le parti (schema del database, convenzioni per le view, note di analisi);
> non contiene step da eseguire.
>
> Ambiente: `C:\Users\RickyMandich\PROJECT\unlimiteddb`, Laravel 12, PHP 8.2 (cmd.exe), MariaDB, Pest, Breeze, deploy Docker + Traefik su VM Oracle (`*.mandich.dev`).
> Progresso puntuale: [`todo.md`](todo.md) (indice) e cartella [`todo/`](todo). Stato del codice: [`README.md`](README.md).

## Come si usa

### Ordine di esecuzione
Eseguire i piani in ordine di numero. Ogni piano elenca in testa i propri prerequisiti. Quando un piano è completato si rinomina da `implementationPlan-NN-...md` a `implementationPlan-V-NN-...md`
e si spunta il suo file in `todo/` (lo stato va segnato anche nell'indice di `todo.md`).

| N. | File | Contenuto | Stato |
|---|---|---|---|
| 00 | [`implementationPlan-V-00-ricostruzioneFondamenta.md`](implementationPlan-V-00-ricostruzioneFondamenta.md) | Fasi 1–4bis: setup, Docker, auth, Resend, import carte, worker | ✅ completato |
| 01 | [`implementationPlan-V-01-ricostruzioneTelegramService.md`](implementationPlan-V-01-ricostruzioneTelegramService.md) | Fase 9a: `TelegramService` | ✅ completato |
| 02 | [`implementationPlan-V-02-ricostruzioneAllineamentoSchema.md`](implementationPlan-V-02-ricostruzioneAllineamentoSchema.md) | Fase 4ter: pivot con `card_id`, relazioni, `publishedAt`, test del job | ✅ completato |
| 03 | [`implementationPlan-V-03-ricostruzioneAdminErrori.md`](implementationPlan-V-03-ricostruzioneAdminErrori.md) | Fase 5: viste admin e email di scan | ✅ completato (gli Step 5.5.6–5.5.8, rimasti aperti, sono stati chiusi dal piano 12 il 2026-10-27) |
| 04 | [`implementationPlan-V-04-ricostruzioneAdminEspansioni.md`](implementationPlan-V-04-ricostruzioneAdminEspansioni.md) | Fase 6: pagina admin espansioni | ✅ completato |
| 05 | [`implementationPlan-V-05-ricostruzioneCatalogoPubblico.md`](implementationPlan-V-05-ricostruzioneCatalogoPubblico.md) | Fase 10: ricerca carte, dettaglio, nuove uscite, navigazione per ospiti (Step 10.2 statistiche mazzo spostato nel piano 07, come Step 7.8) | ✅ completato |
| 06 | [`implementationPlan-V-06-ricostruzioneMazziDominio.md`](implementationPlan-V-06-ricostruzioneMazziDominio.md) | Fase 7a: enum, relazioni, validator, policy dei mazzi | ✅ completato (test dei validator scritti con il piano 18) |
| 07 | [`implementationPlan-V-07-ricostruzioneMazziPagine.md`](implementationPlan-V-07-ricostruzioneMazziPagine.md) | Fase 7b: pagine mazzi, export/import, statistiche mazzo (Step 7.8, ex 10.2 del piano 05) | ✅ completato (verifiche rimaste chiuse con il piano 18) |
| 08 | [`implementationPlan-V-08-ricostruzioneCollezione.md`](implementationPlan-V-08-ricostruzioneCollezione.md) | Fase 8: collezione, carte mancanti/presenti | ✅ completato (2026-10-17, verifiche a mano comprese) |
| 09 | [`implementationPlan-V-09-ricostruzioneBotTelegramWebhook.md`](implementationPlan-V-09-ricostruzioneBotTelegramWebhook.md) | Fase 9b: webhook, comandi, `NotifyAdminJob` | ✅ completato (test 9.7 scritto con il piano 17) |
| 10 | [`implementationPlan-V-10-ricostruzioneApiPubblica.md`](implementationPlan-V-10-ricostruzioneApiPubblica.md) | Fase 11: Sanctum, API pubblica, Resources | ✅ completato (Step 11.1, 11.2, 11.4, 11.5 con 14 test verdi, 11.5.8 `CardBuilder` compatibile con SQLite, suite del 2026-10-26: 111 passati, 4 falliti non dell'API; rinominato `V-` e blocco duplicato di `applyDefaultOrder()` tolto il 2026-10-26); lo Step 11.3 (token) è rimandato |
| 11 | [`implementationPlan-V-11-githubActionBuildGhcr.md`](implementationPlan-V-11-githubActionBuildGhcr.md) | Fase 12: build dell'immagine su GitHub Actions (ghcr.io), script `deploy-image.sh` generico sulla VM (la parte specifica del sito sta negli hook `deploy/` della repo), deploy con pull | ✅ completato (2026-10-26, rollback compreso) |
| 12 | [`implementationPlan-V-12-importCartePerPagina.md`](implementationPlan-V-12-importCartePerPagina.md) | Import carte: un job per pagina invece di uno solo (fix della memoria esaurita a ~180 pagine, `retry_after`, lock, mail con tetto, ripresa con `cards:scan --page=N`); assorbe 5.5.6–5.5.8 del piano 03 (sono i 4 test del job, gli unici ancora rossi nella suite del 2026-10-26). Nato come piano trasversale, numerato 12 il 2026-10-26 perché **prerequisito dello Step 13.4 del piano 13**; i suoi step vanno da 0 a 8, senza "Fase" | ✅ completato (2026-10-27): suite a 122 passati, import completo (32 pagine, 3135 carte, 0 problemi, picco 80 MB). `PAGE_SIZE` = 100 è voluto, il filtro `variantOf` è attivo; mail e ripresa con `--page=N` provate dall'utente |
| 13 | [`implementationPlan-V-13-ricostruzioneDeploy.md`](implementationPlan-V-13-ricostruzioneDeploy.md) | Fase 13: messa in produzione per scambio degli ambienti (vecchia produzione su `unlimiteddb-old`, il sito di test diventa `unlimiteddb.mandich.dev`), verifica post-cutover, rollback | ✅ completato: cutover del 2026-11-25, chiuso il 2026-12-10 (ex piano 12, rinumerato il 2026-10-26) |
| 14 | [`implementationPlan-V-14-variantiCarte.md`](implementationPlan-V-14-variantiCarte.md) | Varianti delle carte: import anche delle varianti (Hyperspace, Showcase...) con riferimento alla carta originale (`cards.original_card_id`), liste con una sola carta per gruppo, scheda con "Altre versioni", mazzi/collezione/API/import mazzi adeguati; import a due fasi (originali, poi varianti). **Prerequisito dello Step 13.4 del piano 13** (il 14 è l'ordine di creazione, non di esecuzione) | ✅ completato (2026-11-24): Step 1–5 applicati il 2026-10-28 e corretti con 14a e 14b, Step 6 in locale il 2026-11-15 (10.801 carte: 3278 originali e 7523 varianti, 0 errori), Step 7 assorbito dallo Step 13.4 del piano 13, Step 8 fatto |
| 14a | [`implementationPlan-V-14a-correzioniVarianti.md`](implementationPlan-V-14a-correzioniVarianti.md) | Correzioni all'esecuzione del piano 14: import di `Builder` in `Card`, `show()` finito in `DeckController` invece che in `CardController`, `cards:scan --phase` non passato al job, default di `$phase` per i job in coda, `dropUnique` mancante, `+` residui nella vista collezione, test (`fakeVariantEntry`, paginazione, ripresa), nota operativa sull'import in corso | ✅ completato (suite a 134 passati il 2026-11-15) |
| 14b | [`implementationPlan-V-14b-deltaCollezioneVarianti.md`](implementationPlan-V-14b-deltaCollezioneVarianti.md) | Carte mancanti: `DeckGapCalculator` somma le copie di tutte le varianti all'originale (decisione dell'utente, nota dello Step 2.5 del piano 14) | ✅ completato |
| 15 | [`implementationPlan-V-15-fixCatenaDoppiaImport.md`](implementationPlan-V-15-fixCatenaDoppiaImport.md) | Import carte: la pagina successiva si accoda una sola volta (`dispatchNext()`), `pcntl` nell'immagine, `$timeout` 600 e `DB_QUEUE_RETRY_AFTER` 720; nato dal reimport sulla VM del 2026-11-25 (due catene in parallelo dalla pagina 18). Da rilasciare prima della prima scansione schedulata (2026-11-30) | ✅ completato |
| 16 | [`implementationPlan-V-16-menuEPaginaMazzi.md`](implementationPlan-V-16-menuEPaginaMazzi.md) | Menu con Mazzi e Collezione, pulsanti nella lista mazzi, visuale da telefono | ✅ completato (2026-12-10) |
| 17 | [`implementationPlan-V-17-botRicercaAlbum.md`](implementationPlan-V-17-botRicercaAlbum.md) | `/search` del bot ad album con pulsanti di pagina, test del webhook | ✅ completato (2026-12-11) |
| 18 | [`implementationPlan-V-18-testEVerifiche.md`](implementationPlan-V-18-testEVerifiche.md) | Test mancanti e verifiche rimaste | ✅ completato (2026-12-11) |
| 53 | [`implementationPlan-V-53-stampaProxy.md`](implementationPlan-V-53-stampaProxy.md) | PDF delle proxy dalla pagina delle carte del mazzo, segnalini e token personali (i piani 19–52 sono elencati in `todo.md`) | codice fatto il 2026-12-30, da verificare dopo il deploy |

### Piani trasversali (non numerati)
| File | Contenuto | Stato |
|---|---|---|
| `implementationPlan-V-12-darkModeUi.md`, `implementationPlan-V-completamentoDarkMode.md` (il "12" è un numero storico: non è il piano 12 dell'import carte) | dark mode della UI | ✅ completati |
| `implementationPlan-V-autoRebuildAssetsOnDockerBuild.md`, `implementationPlan-V-fixCardAspectMigration.md`, `implementationPlan-V-updateFakeCardEntryFromJson.md`, `implementationPlan-V-updateLogoComponent.md` | modifiche puntuali già applicate | ✅ completati |

### Struttura dei file (per l'indice dell'editor Markdown)
Ogni parte usa la stessa gerarchia di titoli: `#` titolo del piano, `##` fase, `###` step, `####` sotto-punto operativo. Ogni cosa da fare è un titolo numerato (`Step N.M`, `N.M.k`), quindi un editor con outline la indicizza da solo.

### Convenzione di codice
PHPDoc bilingue (EN tecnico + IT descrittivo) su ogni metodo non ovvio:
```php
/**
 * English technical description of the method
 * Descrizione italiana "alla buona" del metodo
 *
 * @param Type $parameter Description of parameter
 * @return ReturnType Description of return value
 */
```

## Schema del database (riferimento per tutte le parti)
Tabelle applicative decise, con ogni colonna e il perché. Le parti rimandano qui invece di ripetere lo schema. Dove il codice attuale differisce, è indicato.

### `expansions`
| Colonna | Tipo | Note |
|---|---|---|
| `expansion` | string(10), **PK** | Codice naturale (es. `SOR`, `SHD`): è già la chiave con cui gioco, community e API riconoscono l'espansione, un id numerico sarebbe una duplicazione. |
| `legal_date` | date, nullable | Da quando le carte dell'espansione sono legali in torneo (diverso da `cards.release_date`). |
| `rotation` | string(1), default `'0'` | Etichetta della finestra di rotazione (Premier ammette solo le ultime due). |
| `confirmed` | boolean, default `false` | Un admin ha verificato/corretto i dati (piano 04). |
| `group_main_expansion` | string(10), nullable, **self-FK** | `null` = standalone; uguale al proprio codice = è la principale del gruppo; altro codice = dipende da quella. Propedeutico all'apertura digitale dei booster. |
| `created_at`/`updated_at` | timestamp | |

**Nota token**: i segnalini di un'espansione vivono sotto un codice con prefisso `T` (token di `SOR` → `TSOR`) e sono righe `expansions` a sé stanti: tenerlo a mente in import e filtri.

### `cards`
| Colonna | Tipo | Note |
|---|---|---|
| `id` | string(20), **PK** | `"{expansion}{number}"` (es. `JTL256`), generato dal modello `Card` (hook `creating`), non da una colonna generata del DB (Eloquent non rilegge i valori generati). È la PK su schema ed Eloquent (`$primaryKey = 'id'`, `$incrementing = false`, `$keyType = 'string'`) e il riferimento usato dalle pivot. |
| `expansion` | string(10), FK → `expansions.expansion` | `UNIQUE` insieme a `number`: il piano 14 lo sostituisce con un indice normale (migration applicata senza il `dropUnique`, vedi 14a Step 5). |
| `number` | unsigned integer | |
| `cid` | string, **unique** | `cardUid` dell'API ufficiale: chiave di lookup dell'upsert e identificativo pubblico stabile. **Non** è la PK né una FK delle pivot. |
| `original_card_id` | string(20), nullable, FK → `cards.id` (`cascadeOnDelete`) | **Piano 14, applicato il 2026-10-28 (da correggere con 14a).** `NULL` = la carta è un originale; altrimenti è una variante (Hyperspace, Showcase...) dell'originale indicato. Solo gli originali compaiono nel catalogo, nelle ricerche, nell'API e nei mazzi (`Card::originals()`); la collezione e le ultime uscite mostrano tutte le carte, varianti comprese. Si chiama "original" e non "base" perché `Base` è un tipo di carta. |
| `variant_type` | string(50), nullable | **Piano 14, applicato il 2026-10-28.** Nome della variante come arriva dall'API (`variantTypes`), es. Hyperspace; `NULL` per gli originali. |
| `variant_code` | string(10), nullable | **Piano 14, applicato il 2026-10-28.** `variantId` dell'API (es. `01` = standard), indipendente dalla lingua; `NULL` per gli originali. |
| `unique_card` | boolean, default `false` | Regola "Unica" del gioco. |
| `name` | string | Nome della carta. |
| `title` | string, nullable | Sottotitolo. |
| `type` | enum SQL (`Base`, `Evento`, `Leader`, `Miglioria`, `Miglioria Segnalino`, `Segnalino Credito`, `Segnalino Forza`, `Unità`, `Unità Segnalino`) | Valori **in italiano** come li restituisce l'API con `locale=it` (l'import li salva così), vedi la migration `create_cards_table`. Attenzione a non scrivere query con i nomi inglesi (`Unit`, `Upgrade`, `Event`). Opzionale un enum PHP `CardType` con cast, stesso pattern di `DeckFormat`. |
| `rarity` | enum SQL (`Comune`, `Non Comune`, `Rara`, `Leggendaria`, `Speciale`) | Valori **in italiano**, come li restituisce l'API ufficiale con `locale=it` (l'import li salva così com'è). |
| `cost`, `health`, `power` | unsigned tinyint, nullable | `health` e `power` solo per le unità. |
| `text` | text, nullable | Testo delle abilità. |
| `deploy_text` | text, nullable | Testo dell'abilità "Da schierato" (`deployBox` dell'API), usato per i Leader. |
| `arena` | string, nullable | Arena in cui si gioca un'unità. |
| `artist` | string, nullable | |
| `front_art_path`, `back_art_path` | string, nullable | Path **relativo** nel disk `public` (`cards/{expansion}/{number}-front.{ext}`): le immagini sono scaricate in locale durante l'import. |
| `max_copies` | unsigned tinyint, nullable | Copie massime in un mazzo, valorizzato solo se non è lo standard (eccezione JTL #256 = 15). |
| `release_date` | date, nullable | Quando **questa carta** è uscita, serve alla pagina "Nuove uscite". |
| `created_at`/`updated_at` | timestamp | |

### `aspects` + `card_aspect`
`aspects`: `id`, `name`, `color`, `slug`, `order`, timestamps. `card_aspect`: `card_id` (FK `cards.id`), `aspect_id` (FK `aspects.id`), `position` (unsigned tinyint, default 0: ordine in cui gli aspetti compaiono sulla carta, scritto dal job di import), PK composta, timestamps.
Tabella dedicata invece di una colonna JSON: filtro per aspetto con una join indicizzata, colore/slug/ordine centralizzati per la UI.

### `traits` + `card_trait`
`traits`: `name` (string, **PK**), timestamps. `card_trait`: `card_id` (FK `cards.id`), `trait_name` (FK `traits.name`), PK composta, timestamps.
Il modello si chiama `App\Models\CardTrait` perché `Trait` è una parola riservata di PHP (`$primaryKey = 'name'`, `$incrementing = false`, `$keyType = 'string'`); la tabella resta `traits`.

> **Stato del codice**: le tre pivot (`card_aspect`, `card_trait`, `deck_cards`) hanno la colonna `card_id` (piano 02, applicato). Le pivot `card_aspect` e `card_trait` hanno PK composta `card_id`+`aspect_id` / `card_id`+`trait_name`; `deck_cards` ha PK `deck_id`+`card_id`.

### `decks`
| Colonna | Tipo | Note |
|---|---|---|
| `id` | bigint, PK | Un mazzo non ha un codice naturale stabile. |
| `user_id` | FK `users.id` | |
| `name` | string | Univoco per utente (piano 07/10: rotte `/mazzo/{username}/{deckname}`). |
| `format` | enum SQL (`premier`, `eternal`, `twin_suns`), default `premier` | Cast a `DeckFormat` (piano 06). |
| `is_public` | boolean, default `false` | |
| `assembled` | boolean, default `false` | Se il mazzo è "montato" fisicamente: serve al calcolo delle carte impegnate altrove (piano 08). |
| `version` | integer, default `1` | |
| `previous_version_id` | nullable, self-FK su `decks.id` (`nullOnDelete`) | Catena reale delle versioni. |
| `created_at`/`updated_at` | timestamp | |

Niente `leader_card_id`/`base_card_id`: la cardinalità dipende dal formato (Eternal/Premier 1+1, Twin Suns 2 leader + 1 base), il ruolo si deduce da `cards.type` via `deck_cards`.

### `deck_cards`
`deck_id` (FK `decks.id`), `card_id` (FK `cards.id`), `quantity` (unsigned tinyint), timestamps. PK composta `(deck_id, card_id)`. Niente colonna `role`: `cards.type` distingue già `Leader`/`Base`.
Cardinalità e allineamento dei leader li verifica il validator del formato (piano 06), non lo schema.

### `collection_cards` (piano 08, creata)
`user_id` (FK), `card_id` (FK), `variant` (enum `normal`, `foil`, `hyper`, `prestige`, `hyper_foil`, default `normal`), `quantity` (unsigned smallint), `UNIQUE(user_id, card_id, variant)`. Le varianti di stampa vivono **solo qui**, non nei mazzi.

### `system_errors`
| Colonna | Tipo | Note |
|---|---|---|
| `id` | bigint, PK | |
| `source` | string | Classe/job che ha generato l'errore. |
| `message` | text | Motivo specifico: finisce anche nella mail agli admin. |
| `stack_trace` | text, nullable | |
| `context` | json, nullable | Dati aggiuntivi (payload della carta, messaggio dell'eccezione). |
| `status` | string: `open`/`resolved`/`ignored`, default `open` | Tre stati, non un booleano: "sistemato" e "non è un problema" sono cose diverse. |
| `resolved_at` | nullable timestamp | Valorizzato solo quando lo stato è `resolved`. |
| `created_at`/`updated_at` | timestamp | |

## Convenzioni per le view (riferimento per tutte le parti)
Stack: Blade puro (niente Livewire/Inertia/Vue: la lentezza della vecchia versione era un bug preciso di Livewire), Tailwind con classi utility, Alpine.js solo per interattività leggera, BladewindUI per i componenti di visualizzazione che Breeze non ha (vedi "Componenti Bladewind").

### Corrispondenza cartella, vista e rotta
Sempre la stessa tripla: `view('admin.users.index')` ⇄ `resources/views/admin/users/index.blade.php` ⇄ nome rotta `admin.users.index`. La cartella prende il primo segmento di rotta:
`decks.*` → `resources/views/decks/`, `collection.*` → `collection/`, `cards.*` → `cards/`. Il namespace `Admin\` dei controller si riflette solo sotto `admin.`/`admin/`.

### Layout
Due soli layout radice (Breeze), non crearne altri: `<x-app-layout>` per ogni pagina con navigazione, pubblica o autenticata (titolo nello slot `header`, come `dashboard.blade.php`),
`<x-guest-layout>` solo per le pagine di autenticazione. `<x-app-layout>` è utilizzabile dagli ospiti (Step 10.3 del piano 05 applicato: la navigazione mostra Login/Register se non c'è un utente).
Pubblico vs autenticato non è una cartella diversa: è solo il gruppo di middleware della rotta.

### Componenti condivisi già presenti
`<x-primary-button>`, `<x-secondary-button>`, `<x-danger-button>`, `<x-text-input>`, `<x-input-label>`, `<x-input-error>`, `<x-modal>`, `<x-dropdown>`, `<x-dropdown-link>`, `<x-nav-link>`, `<x-responsive-nav-link>`, `<x-flash-message>`, `<x-badge>`, `<x-card>` (scheda carta della griglia `/carte`), `<x-application-logo>`: usarli sempre, niente `<input>`/`<button>` nudi.
Ogni nuova sezione con pagina indice va aggiunta a **entrambi** i blocchi (desktop e responsive) di `layouts/navigation.blade.php`.
Le icone del sito sono incluse da `layouts/favicons.blade.php`.

### Componenti Bladewind
Libreria `bladewindui/ui` (+ `bladewindui/table`), componenti Blade con prefisso `<x-bladewind.nome>` (es. `<x-bladewind.card>`, `<x-bladewind.description-list>`, `<x-bladewind.button>`). Regole:
- **Quando**: per i widget che Breeze e i componenti del progetto non hanno (card contenitore, liste descrittive, tab, ecc.). Se esiste un componente equivalente tra quelli sopra, si usa quello (stesso principio di "usarli sempre").
- **Non modificare** `resources/views/components/bladewind/*` e `public/vendor/bladewind`: `composer update` li ripubblica con `--force` (`post-update-cmd` in `composer.json`) e le modifiche si perdono. Per cambiarne l'aspetto si passano `class` e prop dal punto d'uso.
- **Dark mode**: i componenti non seguono da soli la palette del progetto, quindi si passano esplicitamente le classi `dark:` (es. `class="bg-white dark:bg-gray-800"`), come in `cards/show.blade.php`.
- **Interattività**: i componenti inoltrano gli attributi extra al tag HTML (`$attributes`), quindi Alpine si usa come sempre. Sui tag dei componenti Blade scrivere `x-on:click="..."` e non `:attr="..."`: il `:` davanti a un attributo di un componente Blade viene letto come espressione PHP, non come binding Alpine (vale anche per `:class`, che va messo solo su tag HTML normali).
- I colori dei badge (`<x-badge>`) non sono Bladewind: `color` deve essere un colore CSS valido (esadecimale), non un nome come `neutral`.

### Componenti estratti al piano 03
- `<x-flash-message>`: file `components/flash-message.blade.php` (il refuso `flash-massage` è stato corretto). Supporta `session('status_level')` (`success`/`error`/`warning`, altrimenti blu).
- `<x-badge :color="...">`: usato per lo stato degli errori (`SystemError::statusColor()`); da riusare per gli aspetti carta.

### Stile Tailwind
- Contenitore pagina: `<div class="max-w-{2xl|4xl|5xl} mx-auto py-6">` (cambia solo la larghezza).
- Titolo pagina nello slot `header`: `font-semibold text-xl text-gray-800 leading-tight`.
- Tabelle: `w-full text-left border-collapse`, celle con `px-3 py-2 border-b`, dentro `<div class="overflow-x-auto">`; lo stesso stile su tutte le tabelle admin.
- Form: `@csrf` subito dopo l'apertura, `@method(...)` subito dopo `@csrf`; errori con `<x-input-error :messages="$errors->get('campo')" class="mt-2" />` sotto ogni campo.
- Non passare mai a una vista una variabile chiamata `$errors`: sovrascrive quella di Laravel (bug corretto al piano 03, Step 5.4.8).

### Viste mail
Pipeline separata: **non** estendono `<x-app-layout>`, usano i componenti Markdown di Laravel (`<x-mail::message>`, `<x-mail::button>`, `<x-mail::table>`).

### Grafici
Unica eccezione al "solo Blade + Alpine": Chart.js via CDN nella pagina statistiche mazzo, con `<canvas>` e `@json(...)`.

## Note di analisi (perché queste scelte)
- **Queue reali invece di fireAndForget**: niente thread simulati via HTTP ricorsivo per aggirare l'assenza di code su Altervista. https://laravel.com/docs/12.x/queues
- **Permessi granulari (Spatie)**: permessi singoli, i ruoli sono scorciatoie per assegnarne un gruppo insieme. https://spatie.be/docs/laravel-permission/v6/introduction
- **Enum + Strategy per i formati mazzo**: aggiungere un formato richiede solo una nuova classe.
- **Blade + Alpine invece di Livewire**: evita per design il rischio della vecchia versione (catalogo intero come proprietà pubblica Livewire).
- **`.env-overrides`**: pattern SWUDB per tracciare `APP_VERSION` in Git.
- **Verifica email nativa**: sostituisce i token custom con `MustVerifyEmail` + middleware `verified`.
- **`system_errors` con 3 stati**: la correttezza dell'import la verifica Pest, non un controllo post-hoc in produzione.
- **Nessuna colonna `deck_cards.role`**: dedotta da `cards.type`.
- **`decks.assembled`**: serve a calcolare non solo cosa manca ma anche cosa si possiede ed è impegnato in un altro mazzo montato.
- **Immagini scaricate in locale**: il sito non dipende dal CDN ufficiale a runtime.
- **Icone generate dall'immagine Docker** a partire da `public/icon-mine.svg`: modificare l'SVG e ricostruire basta, niente rigenerazione manuale.
- **Un'immagine Docker sola per `app` e `worker`**: stesso codice, comando diverso (`php-fpm` / `queue:work`); in dev `image: unlimiteddb:dev` (build solo su `app`), in produzione `ghcr.io/rickymandich/swudb:new` (piano 11, `githubActionBuildGhcr`, completato).
- **Log viewer** (`opcodesio/log-viewer`): pannello dei log dietro il permesso `log.viewer`, linkato dal menu utente.
- Il file `implementationPlan-ricostruzioneUnlimitedDB.pdf` è una vecchia esportazione del piano unico e non è più aggiornato (è in `.gitignore`): da rigenerare da questo indice se serve.

## Backlog (non pianificato in dettaglio)
- Condivisione social dei mazzi
- Tag personalizzati per i mazzi (Aggro/Control/Budget/Meta)
- Modalità offline/PWA per consultazione carte
- Wishlist carte desiderate
- Deck-building guidato per principianti
- Probabilità ipergeometrica di pescare una carta nelle statistiche mazzo (piano 07, Step 7.8)
- Apertura digitale dei booster pack (propedeutico `expansions.group_main_expansion`)

## Riferimenti documentazione Laravel 12

| Argomento | Link |
|---|---|
| Queue | https://laravel.com/docs/12.x/queues |
| Scheduling | https://laravel.com/docs/12.x/scheduling |
| Autenticazione | https://laravel.com/docs/12.x/authentication |
| Autorizzazione (Gates/Policies) | https://laravel.com/docs/12.x/authorization |
| Migrations | https://laravel.com/docs/12.x/migrations |
| Eloquent relationships | https://laravel.com/docs/12.x/eloquent-relationships |
| Eloquent casting (enum) | https://laravel.com/docs/12.x/eloquent-mutators#enum-casting |
| Validazione | https://laravel.com/docs/12.x/validation |
| HTTP Client | https://laravel.com/docs/12.x/http-client |
| Filesystem/Storage | https://laravel.com/docs/12.x/filesystem |
| Mail | https://laravel.com/docs/12.x/mail |
| Resend (mailer Laravel) | https://laravel.com/docs/12.x/mail#resend-driver |
| Resend + Laravel | https://resend.com/docs/send-with-laravel |
| Resend domini/DNS | https://resend.com/docs/dashboard/domains/introduction |
| Testing (Pest) | https://laravel.com/docs/12.x/testing |
| Spatie Laravel-permission | https://spatie.be/docs/laravel-permission/v6/introduction |
| Verifica email | https://laravel.com/docs/12.x/verification |
| Sanctum (API auth) | https://laravel.com/docs/12.x/sanctum |
| API Resources | https://laravel.com/docs/12.x/eloquent-resources |
| Rate limiting rotte | https://laravel.com/docs/12.x/routing#rate-limiting |
