# 14 — Varianti delle carte

Piano: [`implementationPlan-V-14-variantiCarte-Correzione.md`](../implementationPlan-V-14-variantiCarte-Correzione.md), [`implementationPlan-V-14-variantiCarte.md`](../implementationPlan-V-14-variantiCarte.md), [`implementationPlan-V-14a-correzioniVarianti.md`](../implementationPlan-V-14a-correzioniVarianti.md), [`implementationPlan-V-14b-deltaCollezioneVarianti.md`](../implementationPlan-V-14b-deltaCollezioneVarianti.md)

[← Torna al todo generale](../todo.md)

## 14 — Varianti delle carte e Set Promozionali ✅ (chiuso il 2026-11-24, Step 7 assorbito dal 13.4) `implementationPlan-V-14-variantiCarte.md` (aggiornato il 2026-10-28 con divisione promo stile SWUDB; **Step 1–5 applicati il 2026-10-28 ma con errori**: suite a 51 falliti e 76 passati, pagine dei mazzi in 500; correzioni in 14a e 14b qui sotto; storico, chiuso il 2026-11-24)
- Step 0 Verifica preliminare dell'API (facoltativa): superata dall'import completo
- [x] Step 1 Schema e modelli, applicati: migration `2026_10_28_170709_add_variants_and_drop_collection_variant` (`original_card_id`, `variant_type`, `variant_code`, indice normale su `expansion`+`number`, `collection_cards` senza `variant` con unique `(user_id, card_id)`; `cards.id` resta `VARCHAR(20)`, nessun suffisso cid), `Card` (`originalCard()`, `variants()`, `originals()`), `Expansion` (`mainExpansion()`, `subExpansions()`). Da correggere con 14a: manca `use Illuminate\Database\Eloquent\Builder;` in `Card.php` (TypeError su `originals()`, causa della maggior parte dei test rossi) e nella migration manca `dropUnique(['expansion', 'number'])`
- [x] Step 2 (applicati 2.1, 2.3, 2.4, 2.5 con due `+` residui nella vista collezione, 2.6; 2.2 invariato per scelta: `/nuove-uscite` mostra tutte le carte, varianti comprese; 2.5 `DeckGapCalculator` con somma delle varianti: piano 14b, da applicare) Liste solo originali e compatibilità mazzi: `CardSearch` (`apply`, `filterOptions`, `getBounds`), `CardController::newReleases`, `TelegramController`, validazione mazzi e collezione (`whereNull('original_card_id')`), `DeckImporter` con supporto a codici SWUDB (`SOROP_1`, `SORPR_2` ecc.) e riconduzione all'originale; controllo punti non letti (2.8)
- [x] Step 3 (3.2 e 3.3 applicati; **3.1 applicato per errore in `DeckController::show`** al posto di `CardController::show`, le pagine dei mazzi danno 500: 14a Step 2) Scheda carta e API: `CardController::show` (variante → redirect 301 all'originale), sezione "Altre versioni" in `cards/show` con badge espansione/tipo, `CardResource` (`variant_type`, `variant_code`, `original`, `variants`) e `Api\CardController::show`
- [x] Step 4 (applicati 4.1–4.6, con `Fase` nel messaggio Telegram e nel log per pagina aggiunta dall'utente fuori piano; 4.7: `cards:scan --phase` non viene passato al job, 14a Step 3; default di `$phase` per i job in coda, 14a Step 4) Import a due fasi con normalizzazione stile SWUDB (`resolveExpansionCode()` che mappa le promo dei primi set su `SORPR`, `SOROP`, `SORSH`, `SHDPQ` ecc., `createExpansionIfMissing()` con `group_main_expansion`, fallback `hasFoil` se `variantTypes` è vuoto, fallback su espansione seriale se null, interruttore `SWU_VARIANT_IMAGES`)
- [x] Step 5 (scritti, da correggere con 14a Step 7: `fakeVariantEntry()` non definita, test 'pagina' e 'riprende' da adeguare alla seconda fase, `use` mancanti in `CardVariantsTest`) Test Pest: mock `fakeSwuHttp()` a due fasi, test di assegnazione sotto-espansioni promo stile SWUDB, test catalogo, test import mazzi promo SWUDB in `CardVariantsTest.php`; suite intera verde
- [x] Step 6 Applicazione in locale (migrate, cache:forget cards_bounds, scan varianti con tinker di verifica conteggio per espansione promo): fatto il 2026-11-15, 10801 carte (3278 + 7523), 0 errori
- [x] Step 7 (assorbito dal 13.4, aggiornato con il totale 10.801 il 2026-11-24) Rilascio sulla VM (verifica spazio disco, interruttore immagini, `cache:forget cards_bounds`, scan varianti); aggiornare Step 13.4 con totale 10.801 carte
- [x] Step 8 (2026-11-24) README, `todo.md`, indice e rinomina in `implementationPlan-V-14-variantiCarte.md`
- [x] (2026-12-17) `sort[0]=id:asc` nella richiesta dell'import all'API ufficiale: ordine fisso tra le pagine. Da provare con uno scan vero
- Fuori piano, da decidere: ristampe (`reprintOf`) ancora doppie in lista (il badge "N versioni" su `<x-card>` è stato scartato il 2026-12-17: il dettaglio è già in "Altre versioni"; il collegamento `collection_cards.variant` → carte-variante è stato risolto nello Step 2.5: ogni versione è una riga di collezione)
- Import locale in corso (scan `b5170eb9`, pagina 22/32 alle 19:33 del 2026-10-28) col **job della versione precedente** (nei log manca "Fase"): DB da considerare provvisorio, vedi 14a Step 8; il reset pulito di 13.4 lo rifarà

## 14-Correzione ✅ `implementationPlan-V-14-variantiCarte-Correzione.md` (2026-10-29: riunisce 14a e 14b, che restano come storico). Già fatti dall'utente: import `Builder` in `Card`, `show()` nei controller giusti, `use` in `CardVariantsTest`, `+` tolti dalla vista; unico `(expansion, number)` mantenuto per scelta (niente `dropUnique`). Restano: `cards:scan --phase` passato al job, default di `$phase`, `fakeVariantEntry()` e adeguamento dei test 'pagina'/'riprende', test nuovi, `DeckGapCalculator` con varianti, `down()` della migration senza `unique`, verifica suite. Elenco storico di 14a:
- [x] Step 1 `Card.php`: `use Illuminate\Database\Eloquent\Builder;`
- [x] Step 2 Ripristino di `DeckController::show` e `CardController::show` (con redirect 301 delle varianti)
- [x] Step 3 `cards:scan --phase` passato al job (con validazione del valore)
- [x] Step 4 `ImportCardsFromSwuApiJob`: `$phase` con default di proprietà (job già in coda)
- [x] Step 5 Unico `(expansion, number)`: nuova migration (o `dropUnique` nella migration applicata prima di `migrate:fresh`) e `down()` coerente
- [x] Step 6 Vista `collection/index`: due `+` rimasti
- [x] Step 7 Test: `fakeVariantEntry()`, 'pagina' (3 richieste), 'riprende' (solo fase originali), 3 test nuovi (`--phase`, fase sconosciuta, job senza `phase`), `use` in `CardVariantsTest`; suite verde da host
- [x] Step 8 Import locale: superato dal reimport completo del 2026-11-15
- [x] Step 9 (suite a 134 passati il 2026-11-15, README riallineato il 2026-11-15, piano rinominato) Verifica finale, README riallineato (solo a codice funzionante), rinomina in `implementationPlan-V-14a-correzioniVarianti.md`

## 14b — Carte mancanti con varianti `implementationPlan-14b-deltaCollezioneVarianti.md` (scritto il 2026-10-28)
- [x] Step 1 `DeckGapCalculator`: richiesto e posseduto per carta originale (le copie di tutte le varianti si sommano), `JOIN cards` con `COALESCE(original_card_id, id)`
- [x] Step 2 Test `DeckGapCalculatorTest` (variante + originale, solo variante, copie impegnate altrove, altro utente)
- [x] Step 4 README (delta per carta originale) e rinomina in `implementationPlan-V-14b-deltaCollezioneVarianti.md`
