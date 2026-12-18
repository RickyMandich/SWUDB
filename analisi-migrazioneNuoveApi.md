# Analisi: passare alle nuove API del sito ufficiale

Data: 2026-12-18. Documento di partenza: [`differenze-nuova-api-star-wars-unlimited.md`](differenze-nuova-api-star-wars-unlimited.md).
Piano che ne deriva: `implementationPlan-41-nuoveApi.md`.

## 1. In parole semplici

Il vecchio indirizzo (`admin.starwarsunlimited.com/api/card-list`) non risponde più, quindi lo scan delle carte si ferma alla pagina 1.
Il sito ufficiale ha un nuovo "magazzino" dei dati (`back.starwarsunlimited.com/api/card-database/cards`) che dice le stesse cose ma **organizzate in modo diverso**:

- prima c'era **una lista unica** di carte; ora ci sono **tre liste** (leader, basi, tutto il resto), ognuna con le sue pagine;
- prima ogni elemento era "una carta"; ora è "**una stampa** di una carta" (la stessa carta in set diversi, Hyperspace, promo...), e i dati comuni stanno in un blocco `card` dentro la stampa;
- prima il collegamento "questa variante appartiene a quell'originale" era esplicito (`variantOf`); ora non c'è più e va ricostruito;
- i nomi dei campi sono cambiati e molti sono spostati (esempio: il costo non è più nella carta, è dentro `card`);
- le immagini sono su un altro server e, sorpresa, sono molto più pesanti (vedi punto 4).

**Buona notizia:** l'unico pezzo del progetto che parla con l'API ufficiale è `ImportCardsFromSwuApiJob`. Catalogo, mazzi, collezione, desideri, bot ed email leggono tutti dal nostro database, quindi **non cambiano**. Il lavoro è concentrato nell'importer (più una piccola modifica al database e i test).

## 2. Cosa ho letto

- Il documento delle differenze (tutto).
- Il codice dell'importer, il comando `cards:scan`, il downloader delle immagini, il modello `Card`, la migration di `cards`, i test del job, README e `todo.md`.
- I tre campioni in `examples/new`:
  - `get 2-retry.json` (15 stampe: 5 leader, 5 basi, 5 altre): letto tutto;
  - `cards.json` (6 stampe): letto tutto;
  - `get 2.json` (2,6 MB): **il connettore lo taglia a circa 830 KB**, quindi ne ho potuto usare solo 15 leader completi. Il resto non l'ho visto.
- Il vecchio campione (`examples/old/test.json`, anch'esso tagliato a 860 KB) per confrontare i campi vecchi con i nuovi.

Il campione è piccolo (circa 30 stampe diverse): conferma la struttura, ma non copre tutto (nessun segnalino, nessuna rarità "Leggendaria").
`/examples` è nel `.gitignore`: i campioni non sono sul repository, quindi i test dovranno usare una copia ridotta in `tests/Fixtures/`.

## 3. Cosa cambia, dato per dato

| Dato nel nostro database | Prima (vecchia API) | Ora (nuova API) | Nota |
|---|---|---|---|
| Identificativo della carta (`cid`) | `cardUid` | `legacyUid` della stampa | Per gli originali coincide con `card.cardUID`; per le varianti è un valore diverso (quello della singola stampa) |
| Numero | `cardNumber` | `cardNumber` (sulla stampa) | uguale |
| Nome / sottotitolo | `title` / `subtitle` | `card.title` / `card.subtitle` | spostati |
| Unica | `unique` | `card.unique` | spostato |
| Costo, vita, potenza | `cost`, `hp`, `power` | `card.cost`, `card.hp`, `card.power` | **per i leader il costo è nel retro** (`card.reverse.cost`); sul fronte è vuoto, come prima |
| Tipo | `type.data.attributes.name` | `card.types[0].name` | stessi nomi italiani (Leader, Base, Unità...) |
| Rarità | `rarity.data.attributes.name` | `rarity.name` | stessi nomi (Comune, Non Comune, Rara, Speciale) |
| Arena | `arenas.data[0]...name` | `card.arenas[0].name` | stessi nomi (Terrestre, Spaziale) |
| Aspetti | `aspects.data[]` | `card.aspects[]` | **mancano colore e ordine**: vedi rischio 3 |
| Tratti | `traits.data[]` | `card.traits[]` | nomi italiani, uguali |
| Testo | `textStyled` | `card.abilityText_html` o `abilityTextOriginalHtml` | vedi punto 4 |
| Testo "Da schierato" | `deployBoxStyled` | `card.reverse.abilityTextOriginalHtml` | **diverso da quanto scritto nel documento**: vedi punto 4 |
| Artista | `artist` | `card.defaultCardPrinting.artist.name` | vedi punto 4 |
| Immagine fronte / retro | `artFront` / `artBack` | `cardImage` / `reverse.cardImage` | altro server, altre dimensioni |
| Espansione | `expansion.data.attributes.code` + regole per le promo | `set.code` | **codici diversi da quelli che abbiamo già**: vedi punto 4 |
| Variante: tipo e codice | `variantTypes[0].name` e `variantId` ("02", "60"...) | `variantType.name` e `variantType.slug` | i vecchi codici numerici non esistono più |
| Originale di una variante | `variantOf.cardUid` | `card.defaultCardPrinting.legacyUid` (oppure `card.cardUID`) | da ricostruire, vedi punto 4 |
| Data di pubblicazione dell'espansione | `publishedAt` | `set.releaseDate` | ora è la vera data di uscita del set (a volte vuota) |

## 4. Cose che ho scoperto e che il documento delle differenze non diceva (o diceva diverso)

1. **Il testo "Da schierato" non è `auxiliaryText_html`.** Nel vecchio campione `deployBoxStyled` contiene il testo del lato *unità* del leader ("Incursione 1... Quando questa unità completa un attacco..."). Nel nuovo, quel testo sta in `card.reverse.abilityText...`. L'`auxiliaryText` dei leader è invece l'**Azione Epica**. Proposta: `text` = abilità del leader + Azione Epica, `deploy_text` = testo del retro. Non posso verificarlo del tutto sui leader già nel database (il vecchio campione non ne ha con Azione Epica): per questo lo scan conterà quante carte esistenti cambiano testo (rischio 1).
2. **I testi vengono in due versioni.** `abilityText_html` è avvolto in `<div class="payload-richtext">`; `abilityTextOriginalHtml` è pulito, come il vecchio. Uso quello pulito: il wrapper sporcherebbe la ricerca per testo (che già cerca dentro l'HTML).
3. **L'artista non è più sulla carta.** Il campo `artist` della stampa è vuoto in tutte le stampe del campione; il nome si trova in `card.defaultCardPrinting.artist.name` (cioè l'artista della stampa predefinita: per le varianti è quello dell'originale, a volte potrebbe non essere identico).
4. **Gli UID possono perdere lo zero iniziale.** Esempio: `card.cardUID` = `694894752`, mentre lo stesso UID nella stampa predefinita è `0694894752`. Nel database sono stringhe da 10 cifre, quindi gli UID vanno sempre riempiti con zeri a sinistra prima di confrontarli.
5. **`legacyUid` è il ponte con i dati che abbiamo già.** Per gli originali è uguale a `card.cardUID` (il vecchio `cardUid`); per le varianti è il vecchio `cardUid` della singola stampa. Quindi trovo le carte già importate cercando per `legacyUid`, senza creare doppioni. **Le stampe nuove (uscite dopo la chiusura della vecchia API) non lo hanno** (esempio: Moff Gideon, Gift Box 2026): per loro serve un altro identificativo.
6. **I codici delle espansioni non coincidono con i nostri.** Il vecchio importer ricavava `SOROP`, `SHDPR`, `SORSH`... con regole sue; la nuova API ha codici propri (`HMWWP`, `ASHWP`, `GG`, `G26`, `MV26`, `IC27`...). Le carte esistenti **devono tenere l'espansione che hanno** (dall'espansione dipende il loro `id`, usato da mazzi, collezione e desideri); le carte nuove prendono il `set.code` della nuova API.
7. **Alcune stampe arrivano in inglese.** Nel campione 10 stampe su 15 non italiane hanno `locale: "en"` anche chiedendo `it` (promo e varianti senza traduzione). Succedeva anche con la vecchia API (nel vecchio campione ci sono testi in spagnolo e francese): non è un problema nuovo, ma va saputo.
8. **Le immagini pesano molto di più.** L'immagine principale è un PNG da 716×1000 pixel di circa **1 MB**; la versione `w400` è un WebP da 400×559 pixel di circa **38 KB** (la vecchia immagine era 286×400). Con ~10.800 carte, scaricare le principali vorrebbe dire circa 10 GB su una VM da 1 GB di RAM. Uso `w400` (il downloader accetta già il WebP) e, solo se manca, l'immagine principale.
9. **Ogni stampa pesa circa 42 KB di JSON** (nel vecchio ne bastava una frazione, perché si sceglievano i campi con `fields[]`). Una risposta con 3 gruppi × 34 stampe sta intorno ai 4 MB: gestibile, ma è un motivo in più per non esagerare con il numero di stampe per pagina.
10. **Le stampe "originali" sono di due tipi:** `standard` (2.592) e `reprint` (151). Il filtro `default` (2.606) è un'altra cosa e **non** le contiene tutte: 137 stampe standard più vecchie, sostituite da una ristampa, ne restano fuori. Per non perdere carte: originali = `standard` + `reprint`; varianti = `variant` (8.002). Totale 10.745, contro le 10.801 carte che abbiamo oggi (le 56 di differenza vanno spiegate dopo il primo scan).
11. **I tre gruppi hanno la stessa `page` ma pagine diverse.** Chiedere la pagina 5 restituisce la pagina 5 di leader, di basi e di "altre" insieme; i gruppi finiti restituiscono lista vuota (da confermare). Le pagine totali dello scan sono quelle del gruppo più lungo.
12. **I nuovi aspetti non hanno `color` né ordine.** Il vecchio codice usava `updateOrCreate` con `color` e `order`: con i nuovi dati avrebbe **azzerato i colori già presenti**. Gli aspetti esistenti non vanno toccati; si crea solo quelli che mancano.
13. **`cards.id` è lungo al massimo 20 caratteri** e per le varianti è `{espansione}{numero}-{cid}`. Se come `cid` usassi l'`id` nuovo (24 caratteri) l'inserimento fallirebbe. Per le stampe senza `legacyUid` uso come `cid` gli ultimi 10 caratteri dell'id nuovo, e salvo l'id intero in una colonna nuova `swu_id` (vedi sotto).

## 5. Cosa propongo

**Nel database:** una colonna nuova `cards.swu_id` (testo, unica, può essere vuota) con l'id completo della stampa nella nuova API. Serve per riconoscere una carta anche quando `legacyUid` non c'è. Le carte già presenti la riceveranno al primo scan.

**Nell'importer** (`ImportCardsFromSwuApiJob`, stesse due fasi di oggi, scelta confermata):

1. **Fase originali:** stampe `standard` e `reprint`, in due passate (una per filtro). **Fase varianti:** stampe `variant`.
2. **Una pagina per job**, come oggi (lock, ripresa con `--page`, un solo scan alla volta). La pagina `N` chiede la pagina `N` dei tre gruppi insieme, con un `limit` di 34 per gruppo (al massimo ~100 stampe per pagina, come oggi). Valori configurabili da `.env`: `SWU_API_URL` e `SWU_PAGE_LIMIT`.
3. **Un traduttore a parte** (`SwuCardMapper`): prende una stampa dalla nuova API e restituisce i campi che ci servono, con le regole dei punti 3 e 4. Così il job resta leggibile e il traduttore si prova da solo sul campione reale.
4. **Come si riconosce una carta già presente:** prima per `swu_id`, poi per `cid` = `legacyUid`; altrimenti si crea.
5. **Carte già presenti:** si aggiornano tutti i dati **tranne** l'espansione. Lo scan conta quante carte esistenti hanno cambiato testo, nome o rarità e lo scrive nel riepilogo (rischio 1).
6. **Variante → originale:** si cerca l'originale per `card.defaultCardPrinting.legacyUid`, poi per `card.cardUID` (sempre con gli zeri iniziali). Se non si trova, errore su quella carta (come oggi) e lo scan va avanti.
7. **Immagini:** `w400`, e solo per le carte che non hanno già il file.
8. **Fine scan:** il riepilogo confronta le stampe elaborate con il totale dichiarato dall'API e avvisa se non tornano (copre l'eventuale salto di carte tra una pagina e l'altra).
9. **Test:** nuova fixture ridotta in `tests/Fixtures/`, test del job riscritti con la nuova forma, test nuovi per il traduttore (UID con zero, carta senza `legacyUid`, variante, retro del leader, aspetti già colorati, espansione esistente non toccata).

**Non cambiano:** `ScanCards`, il `TelegramController`, il downloader delle immagini (salvo la scelta dell'URL), mazzi, collezione, desideri, API pubblica, email. Va aggiornato il README (sezioni "Scansione carte", "Variabili d'ambiente", "Database" e "Test") e `todo.md`.

## 6. Rischi e cose che non posso verificare da qui

1. **Mappatura dei testi dei leader** (Azione Epica e testo "Da schierato"): ragionevole ma non provata sui dati già nel database. Mitigazione: contatore delle carte esistenti che cambiano testo; **primo scan su una copia del database in locale, non direttamente in produzione**.
2. **Limite massimo di `limit` e ordinamento stabile:** nel campione ho visto `limit` da 2 a 24 e l'ordinamento del sito (`-set._order`). Non so se la nuova API accetta valori più alti né se ordina in modo stabile tra una pagina e l'altra (dal cloud non la raggiungo). Mitigazione: valore configurabile e controllo dei conteggi a fine scan. Nel piano c'è uno step con i comandi `curl` da lanciare dal tuo PC per confermarlo.
3. **Aspetti nuovi:** se la nuova API introduce un aspetto che non abbiamo, verrà creato senza colore e andrà impostato a mano (è un caso raro).
4. **Segnalini e tipi nuovi:** nel campione non ci sono segnalini. Se il nome di un tipo non è tra quelli che il database accetta (`Segnalino Credito`, `Unità Segnalino`...), quella carta finirà in `system_errors` (visibile in `/admin/errori`) senza fermare lo scan.
5. **Differenza di 56 carte** rispetto ai 10.801 del database (o più): da spiegare dopo il primo scan locale.
6. **`.agent/rules`:** la cartella non esiste (il README la dava già per vuota), quindi non ci sono regole di progetto da rispettare oltre alle convenzioni del README.

## 7. Come consegno

Modifico i file direttamente nella tua cartella `unlimiteddb` e a fine lavoro ti lascio il comando da lanciare (`bash/all.sh -m "..."`, perché cambia il codice dell'app). Non posso eseguire la suite Pest sul tuo PC: verifico il traduttore con PHP sul campione reale e i test li lanci tu con `composer test`.
