# Analisi: passaggio alle nuove API del sito ufficiale

Documento di analisi del piano 41. Parte da `differenze-nuova-api-star-wars-unlimited.md` (le differenze tra vecchia e nuova API) e dice cosa cambia nel progetto.

## In due parole

Le vecchie API (`admin.starwarsunlimited.com/api/card-list`) sono state spente, quindi lo scan delle carte (`cards:scan`, ogni lunedì) non funziona più. Le nuove (`back.starwarsunlimited.com/api/card-database/cards`) danno gli stessi dati ma organizzati in modo diverso. Bisogna cambiare **solo il modo in cui il job di import legge i dati**: database, pagine del sito, mazzi, collezione e desideri non cambiano.

## Cosa cambia per chi usa il sito

Niente, se tutto va bene. Le carte già presenti restano le stesse (stessi id, stesse collezioni, stessi mazzi). Dopo il primo scan potrebbero cambiare nome, rarità o testo di qualche carta se l'API ufficiale li ha corretti: il riepilogo finale su Telegram dice quante.

## Come funzionano le nuove API (in breve)

- Ogni elemento restituito è **una stampa** (una versione della carta, con il suo numero e il suo set), non "la carta con le sue varianti attaccate".
- La risposta è divisa in tre elenchi: **leader**, **basi**, **tutte le altre**. Hanno la stessa pagina ma un numero di pagine diverso, quindi lo scan deve scorrere fino alla più lunga.
- Il filtro sul tipo di stampa funziona solo con `default` (2606, esclude 137 stampe originali più vecchie) e `all` (10.745). `standard`, `reprint` e `variant` compaiono nell'elenco dei filtri ma restituiscono 0 carte (verificato con `curl` il 2026-12-19, dopo che il primo scan in produzione aveva dato 0 carte). Si usa `all` e si dividono le stampe leggendo `printingType`: standard 2592, ristampe 151, varianti 8002.
- Il vecchio codice carta (`cardUid`) c'è ancora e si chiama `legacyUid`: è quello che ci permette di riconoscere le carte già nel database. A volte perde lo zero iniziale, per questo lo si riporta sempre a 10 cifre.
- Le carte nuove non hanno `legacyUid`: servono un identificativo nostro in più (`swu_id`, l'`id` della stampa) e, per il vecchio campo `cid`, le ultime 10 lettere dell'`id`.
- I codici dei set non coincidono sempre con quelli che usavamo (le nostre promo `SOROP`, `SHDPR`...). **Le carte già nel database tengono la loro espansione**, perché dall'espansione dipende l'id della carta usato da mazzi, collezione e desideri. Le carte nuove usano il codice dell'API.
- Alcuni campi hanno cambiato posto: l'artista sta nella stampa predefinita della carta, il testo "Da schierato" dei leader sta nel retro (`reverse`), il testo ha un contenitore HTML in più da togliere.
- Le immagini sono disponibili anche in versione WebP 400 px (circa 38 KB invece di circa 1 MB): usiamo quella.

## Cosa è stato deciso

| Tema | Scelta |
|---|---|
| Fasi dello scan | Due fasi come oggi: originali (standard poi ristampe) e varianti |
| Riconoscere le carte già presenti | Prima per `swu_id`, poi per `cid` = `legacyUid` a 10 cifre |
| Espansione delle carte già presenti | Resta com'è |
| Espansione delle carte nuove | `set.code` dell'API |
| Colori degli aspetti | L'API non li dà: quelli già nel DB non si toccano; i nuovi aspetti ricevono un colore di partenza per nome |
| Carte che cambiano | Si aggiornano e vengono contate nel riepilogo finale |

## Rischi e cose da verificare (a mano, con il DB reale)

1. **Limite massimo di carte per pagina** e **ordine stabile**: usiamo `limit=34` e `sort=-set._order` ma non ho potuto interrogare l'API dal mio ambiente (host non raggiungibile). Prova con `curl` prima del primo scan (vedi Step 0 del piano).
2. **Pagine oltre l'ultima di un gruppo**: si presume che tornino vuote; se l'API rispondesse con errore, lo scan si fermerebbe e il messaggio Telegram indicherebbe la pagina.
3. **Testo "Azione Epica" e "Da schierato" dei leader già a DB**: la mappatura è stata verificata su 30 stampe vere ma non sul database reale. Fai il **primo scan su una copia del database** e controlla il numero di "carte cambiate".
4. **Pedine** (segnalini) e carte di rarità **Leggendaria** non erano nei campioni; vanno controllate dopo il primo scan.
5. Differenza di 56 carte tra le 10.801 già a DB e quanto restituisce l'API: da guardare nelle query di verifica dello Step 7.
6. Possibile `legacyUid` condiviso da due stampe (standard e ristampa): in quel caso la seconda viene salvata come carta nuova (protezione già nel job).

## File toccati

`app/Services/SwuCardMapper.php` (nuovo), `app/Jobs/ImportCardsFromSwuApiJob.php`, `app/Models/Card.php`, migration `add_swu_id_to_cards_table`, `config/services.php`, `.env.example`, test e fixture, README, todo.
