# Piano 41: passaggio alle nuove API

Analisi: [`analisi-migrazioneNuoveApi.md`](analisi-migrazioneNuoveApi.md) · Todo: [`todo/41-nuoveApi.md`](todo/41-nuoveApi.md)

## Step 0 — Prove sull'API reale (a mano, prima del primo scan)
- `curl` con `limit` alto per trovare il massimo accettato (default scelto: 34).
- `curl` con `page` oltre l'ultima di un gruppo: deve rispondere con `docs` vuoti, non con un errore.
- Ripetere due volte la stessa pagina con `sort=-set._order`: stesso ordine.

## Step 1 — Mapper
`app/Services/SwuCardMapper.php`: da una stampa dell'API ai campi del DB (UID a 10 cifre, testi, artista, set, aspetti, tratti, immagini `w400`, UID dell'originale).

## Step 2 — Database
Migration `2026_12_19_100000_add_swu_id_to_cards_table.php` (`swu_id` string 40, nullable, unica, dopo `cid`); `swu_id` in `Card::$fillable`.

## Step 3 — Configurazione
`config/services.php`: `services.swu.api_url`, `page_limit`, `sort` (variabili `SWU_API_URL`, `SWU_PAGE_LIMIT`, `SWU_SORT`, commentate in `.env.example`).

## Step 4 — Job di import
`ImportCardsFromSwuApiJob`: nuova richiesta, unione dei tre gruppi, stadi `standard` → `reprint` → `variant`, ricerca carta per `swu_id` poi `cid`, espansione delle carte esistenti invariata, `firstOrCreate` per gli aspetti (colore per slug, `order` = max + 1), conteggio delle carte cambiate e controllo stampe attese/ricevute nel riepilogo, chiave di cache della pagina successiva con lo stadio.

## Step 5 — Test
Fixture `tests/Fixtures/swu-new-api.json` (6 stampe vere); `SwuCardMapperTest` (nuovo); `ImportCardsFromSwuApiJobTest` riscritto per la nuova API.

## Step 6 — Documentazione
README (Scansione carte punti 3 e 7, variabili d'ambiente, database, servizi, test), `todo.md`, `todo/41-nuoveApi.md`.

## Step 7 — Verifica sul DB reale (a mano)
Primo scan su una copia del database; controllare: carte cambiate nel riepilogo Telegram, `SystemError` generati, `SELECT COUNT(*) FROM cards WHERE swu_id IS NULL` (carte non più restituite dall'API), tipi `Pedina` e rarità `Leggendaria`, differenza delle 56 carte.
