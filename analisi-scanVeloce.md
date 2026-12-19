# Analisi: rendere veloce lo scan delle carte (piano 42)

## In due parole

Oggi lo scan impiega circa **107 minuti**: scarica 293 pagine di carte due volte (una per le originali, una per le varianti), una pagina alla volta, e per ogni carta riscrive tutto nel database anche quando non è cambiato nulla. Si può fare molto meglio con tre mosse, che includono la tua idea:

1. **Un job per ogni carta**, così più worker lavorano insieme e un errore su una carta non ferma le altre.
2. **Una sola passata** sull'API con il filtro `all`: le varianti che hanno già l'originale nel database partono subito, le altre aspettano in una lista e partono quando tutte le originali sono finite.
3. **Saltare le carte invariate**: dopo il primo giro, lo scan settimanale tocca solo le carte nuove o modificate.

## Dove va il tempo oggi

Dai log di oggi: 586 pagine in 107 minuti, cioè circa **11 secondi a pagina** (34 carte per ciascuno dei tre gruppi, fino a circa 100 carte). Il terzo scan non scaricava quasi nessuna immagine (erano già tutte presenti), quindi le immagini non sono il collo di bottiglia. I candidati sono tre: l'attesa dell'API (circa 1,5 MB a pagina), le molte piccole scritture sul database (per ogni carta circa 15 interrogazioni, anche se la carta non cambia) e il fatto che tutto avviene in fila.

Il log di oggi non distingue questi tempi. Per questo il piano inizia **misurando**: il job scriverà quanto impiega a scaricare la pagina e quanto a elaborarla, così si regola il numero di worker con i numeri veri e non a naso.

## Come funzionerà

**Job pagina** (scarica e smista). Prende una pagina dall'API e, con una sola interrogazione, guarda quali di quelle carte esistono già e con quale "impronta". Le carte invariate vengono scartate subito, tranne quelle a cui manca ancora un'immagine. Aspetti, tratti ed espansioni che servono vengono creati qui, una sola volta, per evitare che due worker li creino insieme. Dopo la pagina 1 si conosce il numero di pagine e le altre pagine vengono messe in coda tutte insieme, così si scaricano in parallelo.

**Job carta** (uno per carta da salvare o aggiornare). Riceve i dati già trasformati dal mapper (non il documento grezzo dell'API: pesa un decimo) e salva la carta con aspetti e tratti. Se fallisce, si ritenta solo quella carta.

**Varianti.** Una variante il cui originale è già nel database parte subito. Se l'originale è nuovo e nello stesso scan, la variante entra nella lista d'attesa e parte quando tutte le carte non-variante sono finite. In questo modo non servono due passate sull'API.

**Immagini.** Un job separato per ogni immagine, con più tentativi e attesa crescente (come hai chiesto). Se i tentativi finiscono, l'errore viene salvato come `SystemError` e arriva nella mail agli admin. Poiché una carta invariata viene saltata solo se ha già le immagini, al prossimo scan si ritenta comunque, senza aspettare che qualcosa cambi.

**Chiusura dello scan.** Quando tutte le pagine, le carte e le varianti in attesa sono finite, parte il riepilogo (Telegram, mail agli admin, desideri). Gli errori sulle immagini non bloccano questo momento: se ne parla nel riepilogo come "immagini ancora in coda".

## Impronta delle carte e carte invariate

Aggiungiamo `cards.swu_hash`: un'impronta dei dati che importiamo. Se alla riscansione è identica, la carta non viene toccata. **Il primo scan dopo questa modifica riscrive tutto** (nessuna carta ha ancora l'impronta) e ci mette quanto gli scan di oggi o meno; dal secondo in poi sarà molto più veloce.

## Worker

Tu chiedi se due sono troppo pochi. Con il nuovo schema i job per carta sono molto brevi (qualche millisecondo), ma i job pagina passano quasi tutto il tempo ad aspettare l'API: più worker significa più pagine scaricate insieme. La VM ha 1 GB di memoria secondo il commento nel codice, e un worker occupa circa 50-90 MB, quindi non esagero.

Proposta: una **coda dedicata `scan`** con i propri worker (3 di partenza, configurabile), separata dalla coda normale. Così le altre attività del sito (mail, notifiche) non restano bloccate dietro 10.000 job e i 2 worker attuali restano com'erano. Il numero si regola dopo le misure.

L'API ufficiale non è nostra: scaricare molte pagine insieme potrebbe farci rifiutare le richieste. Il numero di pagine in parallelo è limitato dal numero di worker e, se l'API risponde 429 o 5xx, il job pagina ritenta con attesa crescente.

## Cosa non cambia

Database dei mazzi, collezione, desideri e le pagine del sito. Anche il comando `/scan` su Telegram e `cards:scan` restano come ora.

## Rischi e cose da verificare

1. **Concorrenza:** con più worker, aspetti, tratti ed espansioni non possono più essere creati dentro il job carta (due carte nuove con lo stesso aspetto si pesterebbero i piedi): per questo li creiamo nel job pagina.
2. **Contatori:** "elaborate / nuove / cambiate" devono essere incrementati in modo sicuro da più worker contemporaneamente (cache con incremento atomico).
3. **Riprendere uno scan interrotto:** oggi `--page` ripartiva da una pagina; con le pagine indipendenti basta rilanciare, perché le carte già salvate e invariate vengono saltate. Lo tengo come comportamento e aggiorno il messaggio di errore.
4. **Lista d'attesa delle varianti:** sta nella cache. Su un database vuoto sarebbero migliaia di varianti (circa 25 MB nella cache `database`): è un caso raro (solo il primo avvio assoluto) e lo accetto.
5. **Tempo atteso:** non lo prometto prima delle misure. Il minimo teorico è il tempo per scaricare 293 pagine con il parallelismo che l'API accetta.
6. **Test:** l'intero test del job va riscritto, perché la struttura cambia (job pagina, job carta, job immagine).
7. **Limite di una singola pagina:** resta 34 per gruppo (non ho potuto provare valori più alti). Con le misure si può provare ad alzarlo.

## File toccati

`app/Jobs/ImportCardsFromSwuApiJob.php` (diventa il job pagina), nuovi `ImportCardJob` e `DownloadCardImageJob`, `SwuCardMapper`, migration `swu_hash`, `docker/supervisor/worker.conf` (coda `scan`), `config/services.php`, `.env.example`, test, README, todo.
