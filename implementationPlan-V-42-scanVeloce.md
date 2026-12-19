# Piano 42: scan veloce (un job per carta, una sola passata, carte invariate saltate)

Analisi: [`analisi-scanVeloce.md`](analisi-scanVeloce.md) · Todo: [`todo/42-scanVeloce.md`](todo/42-scanVeloce.md)

## Step 1 — Database
Migration `add_swu_hash_to_cards_table` (`swu_hash` string 40 nullable); `swu_hash` in `Card::$fillable`.

## Step 2 — Coordinamento dello scan
`app/Services/CardScanRun.php`: contatori atomici in cache (carte in lavorazione, salvate, cambiate, invariate, pagine finite), lista d'attesa delle varianti, `advance()` (quando pagine e carte sono finite parte la seconda fase con le varianti in attesa, poi `finish()`), `finish()` con riepilogo, notifiche, desideri e rilascio del lock (spostato dal job pagina).

## Step 3 — Job
- `ImportCardsFromSwuApiJob` diventa il job **pagina**: scarica una pagina con filtro `all`, mappa le stampe, ne confronta l'impronta con `cards.swu_hash` (una query), crea espansioni, aspetti e tratti sotto lock, accoda un `ImportCardJob` per ogni carta nuova o cambiata (le varianti senza originale vanno in lista d'attesa) e un `DownloadCardImageJob` per le carte invariate a cui manca un'immagine. La pagina 1 accoda tutte le altre.
- `ImportCardJob`: salva una carta con aspetti e tratti, accoda le immagini.
- `DownloadCardImageJob`: una immagine, 5 tentativi con attesa crescente, `SystemError` se falliscono tutti.
- Tutti sulla coda `scan`.

## Step 4 — Worker e comandi
`docker/supervisor/worker.conf`: programma `laravel-scan-worker` (`--queue=scan`, 3 processi); `docker-compose.dev.yml`: worker su `scan,default`. `cards:scan` perde `--page` e `--phase`. Tempi (download pagina, elaborazione) nel log di ogni pagina.

## Step 5 — Test
Riscritti per i tre job (coda sincrona), più test di `CardScanRun`: carta invariata saltata, variante in attesa dell'originale, immagine ritentata.

## Step 6 — Documentazione e verifica
README (Scansione carte, worker, comandi, database), todo. Verifica a mano: primo scan (riscrive tutto e salva le impronte), poi un secondo scan per misurare il tempo di una scansione "a vuoto".
