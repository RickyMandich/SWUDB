# Piano 41 — Passaggio alle nuove API del sito ufficiale

Analisi: [`analisi-migrazioneNuoveApi.md`](analisi-migrazioneNuoveApi.md) (da leggere prima). Documento sulle differenze: [`differenze-nuova-api-star-wars-unlimited.md`](differenze-nuova-api-star-wars-unlimited.md). Avanzamento: [`todo/41-nuoveApi.md`](todo/41-nuoveApi.md).

**Obiettivo:** far tornare a funzionare `cards:scan` (e `/scan` da Telegram) con `https://back.starwarsunlimited.com/api/card-database/cards`, senza creare doppioni delle carte già nel database e senza toccare nulla fuori dall'importer.

**Decisioni prese** (modificabili prima dell'esecuzione):
- due fasi come oggi: originali = stampe `standard` + `reprint`, varianti = stampe `variant`;
- le carte esistenti si riconoscono per `swu_id` (nuovo) e poi per `cid` = `legacyUid`; **mantengono la loro espansione**;
- immagini `w400` (WebP), con ripiego sull'immagine principale;
- `text` = `abilityTextOriginalHtml` (+ Azione Epica), `deploy_text` = `reverse.abilityTextOriginalHtml`;
- consegna: file sul PC, commit con `bash/all.sh`.

## Step 0 — Prove da fare sul tuo PC (due `curl`, non bloccanti)

Servono a scegliere `SWU_PAGE_LIMIT`; senza risposta il default è 34 (tre gruppi → al massimo ~100 stampe per pagina).

```bash
# 1) la nuova API accetta limit più alti? (guarda "limit" e quante docs tornano)
curl -s "https://back.starwarsunlimited.com/api/card-database/cards?locale=it&page=1&limit=100&filters%5BprintingType%5D=variant" | head -c 600
# 2) cosa torna oltre l'ultima pagina di un gruppo? (leaders ha 537 stampe: con limit=100 le pagine sono 6)
curl -s "https://back.starwarsunlimited.com/api/card-database/cards?locale=it&page=7&limit=100&filters%5BprintingType%5D=variant" | head -c 600
```

## Step 1 — Migration `swu_id`

File `database/migrations/2026_12_18_120000_add_swu_id_to_cards_table.php`: colonna `swu_id` `string(40)` nullable, unica, dopo `cid`. `down()` la toglie. Nessun backfill: le carte esistenti la ricevono al primo scan.

## Step 2 — `Card` e configurazione

- `app/Models/Card.php`: `swu_id` in `$fillable`.
- `config/services.php`, chiave `swu`: `api_url` (`SWU_API_URL`, default `https://back.starwarsunlimited.com/api/card-database/cards`), `page_limit` (`SWU_PAGE_LIMIT`, default 34), `sort` (`SWU_SORT`, default `-set._order`). `variant_images` resta com'è.
- `.env.example`: le tre variabili nuove, commentate.

## Step 3 — `app/Services/SwuCardMapper.php`

Classe senza dipendenze da Laravel con `map(array $doc): array` e `uid(mixed): ?string`. Restituisce:

| Chiave | Origine |
|---|---|
| `swu_id` | `id` |
| `cid` | `uid(legacyUid)`, altrimenti ultimi 10 caratteri di `id` |
| `printing` | `printingType.slug` |
| `number` | `cardNumber` |
| `name`, `title`, `unique_card` | `card.title`, `card.subtitle`, `card.unique` |
| `type`, `rarity`, `arena` | `card.types[0].name`, `rarity.name`, `card.arenas[0].name` |
| `cost`, `health`, `power` | `card.cost`, `card.hp`, `card.power` |
| `text` | `card.abilityTextOriginalHtml` (altrimenti `abilityText_html` senza il `<div class="payload-richtext">`), più `auxiliaryTextOriginalHtml` se c'è; stringa vuota → `null` |
| `deploy_text` | `card.reverse.abilityTextOriginalHtml` (vuoto → `null`) |
| `artist` | `doc.artist.name`, altrimenti `card.defaultCardPrinting.artist.name` |
| `set` | `code`, `name`, `release_date` (`Y-m-d` o `null`) da `set` |
| `variant_type`, `variant_code` | `variantType.name`, `variantType.slug` |
| `has_foil` | `hasFoil` |
| `original_uids` | `uid(card.defaultCardPrinting.legacyUid)` e `uid(card.cardUID)`, senza vuoti né doppioni, in quest'ordine |
| `aspects` | `[{name, slug}]` da `card.aspects` |
| `traits` | nomi da `card.traits` |
| `front_url`, `back_url` | `cardImage.sizes.w400.url` ?? `cardImage.url`; stessa cosa su `reverse.cardImage` |

`uid()`: stringa o numero → stringa di sole cifre riempita a 10 con zeri a sinistra; altro → `null`.

## Step 4 — `ImportCardsFromSwuApiJob`

1. **Richiesta:** `config('services.swu.api_url')` con `locale=it`, `page`, `limit`, `sort`, `filters[printingType]`. Timeout 60 s, `retry(3, 2000, throw: false)`, errore → `RuntimeException` come oggi.
2. **Stadi:** `originals/standard` → `originals/reprint` → `variants/variant`. Nuova proprietà `?string $printing = null` e quarto parametro del costruttore; `printing()` la ricava dalla fase se è `null` (i job già in coda restano validi). `dispatchNext` e la chiave di cache dell'unica catena includono lo stadio.
3. **Risposta:** si uniscono `leaders.docs`, `bases.docs`, `other.docs`; `lastPage` = massimo di `totalPages` dei tre gruppi; alla pagina 1 di ogni stadio la somma dei `totalDocs` entra in `state['expected']`.
4. **`processCard`:** cerca per `swu_id`, poi per `cid`; nuova → crea. Espansione: solo alle carte nuove (`set.code`; si crea l'`Expansion` se manca, con `legal_date` = `set.release_date` o oggi). Nella fase varianti: `original_card_id` cercato con `original_uids` in ordine (errore se nessuno esiste), `variant_type`, `variant_code`. `release_date` solo alla creazione; regola JTL 256 invariata. Ritorna se la carta è stata elaborata e se una carta già esistente ha cambiato `name`, `title`, `rarity`, `text` o `deploy_text`.
5. **Aspetti e tratti:** `Aspect::firstOrCreate(['name'], ['color' => null, 'order' => max+1, 'slug'])`: **mai** `updateOrCreate`, per non azzerare i colori.
6. **Immagini:** da `front_url` e `back_url`; resto invariato (salta se il percorso esiste, `SWU_VARIANT_IMAGES`).
7. **Stato e riepilogo:** `state['seen']`, `state['expected']`, `state['changed']` (con `?? 0` per gli stati già in cache). Il messaggio finale aggiunge "N carte esistenti con dati cambiati" e, se `seen` ≠ `expected`, "attenzione: elaborate X stampe su Y dichiarate".
8. **Eliminati:** `resolveExpansionCode`, `API_URL` come costante fissa, il filtro `variantOf`, i `fields[]`.

## Step 5 — Test

- `tests/Fixtures/swu-new-api.json`: estratto ridotto dal campione (3 leader, 2 basi, qualche unità; tra queste un originale, una ristampa, varianti Hyperspace e promo, una stampa senza `legacyUid`, un UID con zero iniziale).
- `tests/Feature/Services/SwuCardMapperTest.php`: UID con zeri; `cid` di ripiego; leader (retro, `text`, `deploy_text`, costo vuoto); artista da `defaultCardPrinting`; immagine `w400` e ripiego; testo senza wrapper.
- `tests/Feature/Jobs/ImportCardsFromSwuApiJobTest.php` riscritto: stesse situazioni di oggi con la nuova forma (creazione, paginazione sui tre gruppi, SystemError su dati malformati, mail, ripresa con `--page`, lock, 5xx, `failed()`, tetto della mail, seconda scansione, `release_date`, catena unica, desideri, scan ripreso, promo) più: carta esistente trovata per `cid` e per `swu_id` senza doppioni; espansione esistente non toccata; colore dell'aspetto non azzerato; variante legata all'originale (anche con UID senza zero); conteggio carte cambiate e avviso `seen` ≠ `expected`.
- `cards:scan` e `--phase`: i test restano.

## Step 6 — Documentazione

README: "Scansione carte" (nuovo indirizzo, tre gruppi, stadi, `swu_id`, riconoscimento delle carte, immagini `w400`), "Variabili d'ambiente" (`SWU_API_URL`, `SWU_PAGE_LIMIT`, `SWU_SORT`), "Database" (`cards.swu_id`), "Test", struttura cartelle (`SwuCardMapper`, `tests/Fixtures`). `todo.md`: riga 41 e aggiornamento della voce sullo scan. `todo/41-nuoveApi.md`: avanzamento.

## Step 7 — Verifiche da fare dopo

1. `composer test` sul PC.
2. **Primo scan in locale su una copia del database di produzione**, non in produzione: `php artisan cards:scan`. Controllare nel messaggio finale: carte elaborate ≈ 10.745, "esistenti con dati cambiati" bassa (se è nell'ordine delle migliaia la mappatura dei testi è sbagliata), nessun avviso `seen` ≠ `expected`.
3. Query di controllo: `SELECT COUNT(*) FROM cards;` (atteso ≥ 10.801, nessuna perdita), `SELECT COUNT(*) FROM cards WHERE swu_id IS NULL;` (carte non più presenti nella nuova API), `SELECT COUNT(*) FROM cards WHERE original_card_id IS NOT NULL AND original_card_id NOT IN (SELECT id FROM cards);` (deve essere 0).
4. Solo dopo, commit con `bash/all.sh -m "..."` e deploy.

## Step 8 — Chiusura

Rinominare il file in `implementationPlan-V-41-nuoveApi.md`, spuntare `todo/41-nuoveApi.md`, riga 41 in `todo.md` su ✅.
