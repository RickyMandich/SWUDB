# 24 — Le proxy non coprono le carte mancanti (`decks.gap`)

## Analisi
Oggi ogni carta del mazzo si copre con copie vere, poi prestiti, poi proxy: una carta coperta da proxy sparisce dalle mancanti.
Da ora la proxy non copre nulla: la carta resta tra le mancanti (o impegnate altrove) e la pagina segnala che si può usare una proxy.

Scelte dell'utente (2026-12-12):
- lista da copiare: le proxy sono incluse tra le mancanti; la casella diventa "Escludi quelle di cui ho una proxy" (spenta);
- vista "Carte presenti": il riquadro "Coperte da proxy" si toglie.

Resta invariato: una proxy usata da un altro mazzo assemblato non è proposta per questo.

## Step 1 — `app/Services/DeckGapCalculator.php`
- Le proxy non si sottraggono da quello che manca (`shortfall = richieste - vere - prestiti`).
- `proxy` = copie scoperte per cui c'è una proxy libera (sottoinsieme di `missing` + `reservedElsewhere`).
- "Impegnate altrove" conta solo le copie vere prese dagli altri mazzi.

## Step 2 — `DeckController::gap`
- La vista "presenti" non ha più la lista `proxy`.
- La lista da esportare non ha bisogno di cercare a parte le carte con proxy.

## Step 3 — viste
- `decks/gap.blade.php`: via "Coperte da proxy"; badge "Proxy utilizzabile ×N" e "−1 proxy" sulle righe mancanti / impegnate (le proxy si assegnano prima alle mancanti, poi alle impegnate, per non contarle due volte); "Proxy +1" solo se le proxy non bastano; casella "Escludi quelle di cui ho una proxy"; tessera "Proxy utilizzabili"; testi.
- `components/gap-actions.blade.php`: commento.

## Step 4 — test
`DeckGapCalculatorTest`, `DeckGapTest`, `ProxyTest`: aggiornare i casi che davano per coperte le carte con proxy e aggiungere il caso della proxy usata da un altro mazzo.

## Step 5 — documentazione
README, `todo.md`, rinomina in `implementationPlan-V-24-proxyNonContano.md`.
