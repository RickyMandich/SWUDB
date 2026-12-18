# Star Wars: Unlimited — differenze nella nuova API

## Scopo e perimetro

Questo documento descrive **come cambia la nuova API ufficiale rispetto alla precedente**: endpoint, parametri, struttura delle risposte e posizione dei dati.

Non contiene istruzioni per modificare l'importer e non propone una nuova logica applicativa. Le descrizioni si basano sulle richieste registrate nel HAR del sito ufficiale e sui JSON analizzati, compreso `get 2-retry.json`.

## 1. Endpoint

La vecchia API utilizzata dal progetto era:

```http
GET https://admin.starwarsunlimited.com/api/card-list
```

La nuova API osservata usa il backend:

```http
https://back.starwarsunlimited.com/api/
```

Le risorse principali del database carte sono:

```http
GET /api/card-database/cards
GET /api/card-database/filters?locale=it
```

Sono state osservate anche queste risorse del sito:

```http
GET /api/config?locale=it
GET /api/pages/slug/card-database?locale=it&depth=2
```

Le ultime due non sono l'elenco delle carte: la prima restituisce configurazioni del sito, la seconda i dati CMS della pagina del database.

## 2. Parametri della richiesta carte

La richiesta registrata nel HAR è:

```http
GET https://back.starwarsunlimited.com/api/card-database/cards?locale=it&page=1&sort=-set._order&limit=24&filters[printingType]=default&filterMethods[aspects]=and
```

Parametri osservati:

| Parametro | Esempio | Funzione |
|---|---|---|
| `locale` | `it` | Lingua dei contenuti |
| `page` | `1` | Pagina richiesta |
| `sort` | `-set._order` | Ordinamento per ordine del set, decrescente |
| `limit` | `24` | Numero massimo di record per pagina e per gruppo |
| `filters[printingType]` | `default` | Selezione del tipo di stampa |
| `filterMethods[aspects]` | `and` | Metodo di combinazione dei filtri sugli aspetti |

Nel JSON di prova caricato successivamente, la richiesta con `printingType=all` e `limit=5` ha restituito 5 record per ciascun gruppo. Il parametro `limit` non indica quindi il numero complessivo di record dell'intera risposta: viene applicato separatamente ai tre gruppi.

## 3. La risposta non è più una lista unica

La vecchia API restituiva una struttura Strapi del tipo:

```json
{
  "data": [
    {
      "id": 123,
      "attributes": {
        "title": "..."
      }
    }
  ],
  "meta": {}
}
```

La nuova API restituisce tre gruppi distinti:

```json
{
  "leaders": {
    "docs": [],
    "totalDocs": 180,
    "limit": 24,
    "totalPages": 8,
    "page": 1
  },
  "bases": {
    "docs": [],
    "totalDocs": 105,
    "limit": 24,
    "totalPages": 5,
    "page": 1
  },
  "other": {
    "docs": [],
    "totalDocs": 2321,
    "limit": 24,
    "totalPages": 97,
    "page": 1
  }
}
```

I numeri nell'esempio sono quelli osservati con `printingType=default` nel HAR.

Ogni gruppo contiene il proprio array `docs` e i propri dati di paginazione:
- `totalDocs`
- `limit`
- `totalPages`
- `page`
- `pagingCounter`
- `hasPrevPage`
- `hasNextPage`
- `prevPage`
- `nextPage`

Di conseguenza, la risposta non ha una paginazione unica: `leaders`, `bases` e `other` possono avere un numero di pagine diverso.

### Conteggi osservati

| Filtro stampa | Leaders | Bases | Other | Totale |
|---|---:|---:|---:|---:|
| `default` | 180 | 105 | 2.321 | 2.606 |
| `all` | 537 | 262 | 9.946 | 10.745 |

I conteggi `default` provengono dal HAR. Quelli `all` provengono dal JSON `get 2-retry.json`.

## 4. Il cambiamento più importante: carta e stampa sono separate

Nella nuova risposta ogni elemento di `docs` rappresenta una **singola stampa** di una carta.

Il record è diviso in due livelli:

- `doc.card`: informazioni della carta, comuni alle sue stampe;
- `doc`: informazioni specifiche di quella stampa.

Esempio schematico:

```json
{
  "id": "ID_DELLA_STAMPA",
  "cardNumber": 1,
  "printingType": {},
  "variantType": {},
  "isDefault": true,
  "set": {},
  "rarity": {},
  "cardImage": {},
  "reverse": {},
  "legacyUid": "...",
  "card": {
    "cardUID": "...",
    "title": "...",
    "subtitle": "...",
    "cost": 0,
    "power": 0,
    "hp": 0,
    "types": [],
    "aspects": [],
    "traits": [],
    "arenas": [],
    "keywords": [],
    "abilityText_html": "..."
  }
}
```

### Campi della stampa (`doc`)

Tra i campi osservati sul record esterno:

| Campo | Contenuto |
|---|---|
| `id` | Identificativo del record di stampa |
| `legacyId` | Identificativo legacy, quando presente |
| `legacyUid` | UID legacy della stampa |
| `cardNumber` | Numero della carta nella stampa |
| `printingType` | Tipo generale di stampa |
| `variantType` | Categoria specifica della variante |
| `isDefault` | Indica se questa è la stampa predefinita |
| `set` | Set di appartenenza |
| `rarity` | Rarità della stampa |
| `artist` | Artista, quando presente |
| `orientation` | Orientamento |
| `hasFoil` | Indicazione foil |
| `cardImage` | Immagine della stampa |
| `reverse` | Dati del retro, quando presenti |
| `locale` | Lingua |
| `url` | Percorso della pagina della carta |

Non tutti i campi opzionali sono presenti in ogni record o in ogni gruppo.

### Campi della carta (`doc.card`)

Tra i campi osservati dentro `card`:

- Identità e descrizione: `cardUID`, `title`, `subtitle`, `unique`, `slug`.
- Valori di gioco: `cost`, `power`, `hp`.
- Classificazioni: `types`, `auxTypes`, `aspects`, `traits`, `arenas`, `keywords`, `tags`, `gameFormats`.
- Testi: `abilityText_html`, `auxiliaryText_html`.
- Dati aggiuntivi: `reverse`, `defaultCardPrinting`, `cardNotes`.

La struttura effettiva può includere anche campi tecnici, identificativi e campi di ricerca.

## 5. Differenze nei nomi e nella posizione dei campi

Questa tabella mostra le corrispondenze osservate tra i campi della vecchia API e quelli della nuova.

| Vecchia API | Nuova API | Cambiamento |
|---|---|---|
| `attributes.cardUid` | `doc.card.cardUID` | Spostato dentro `card`; cambia anche la capitalizzazione di `UID` |
| `attributes.cardNumber` | `doc.cardNumber` | È un dato della stampa, quindi resta fuori da `card` |
| `attributes.title` | `doc.card.title` | Spostato dentro `card` |
| `attributes.subtitle` | `doc.card.subtitle` | Spostato dentro `card` |
| `attributes.unique` | `doc.card.unique` | Spostato dentro `card` |
| `attributes.cost` | `doc.card.cost` | Spostato dentro `card` |
| `attributes.hp` | `doc.card.hp` | Spostato dentro `card` |
| `attributes.power` | `doc.card.power` | Spostato dentro `card` |
| `textStyled` / testo abilità | `doc.card.abilityText_html` | Nuovo nome e posizione |
| `deployBoxStyled` | `doc.card.auxiliaryText_html` | Campo simile per funzione, ma equivalenza completa non verificata |
| `expansion.data.attributes` | `doc.set` | Relazione Strapi sostituita da oggetto incorporato |
| `type.data.attributes` | `doc.card.types[]` | Relazione sostituita da array di oggetti |
| `aspects.data[]` | `doc.card.aspects[]` | Relazione Strapi sostituita da array |
| `traits.data[]` | `doc.card.traits[]` | Relazione Strapi sostituita da array |
| `arenas.data[]` | `doc.card.arenas[]` | Relazione Strapi sostituita da array |
| `keywords.data[]` | `doc.card.keywords[]` | Relazione Strapi sostituita da array |
| `rarity.data.attributes` | `doc.rarity` | Oggetto incorporato sul record della stampa |
| `variantTypes.data[]` | `doc.variantType` | Nel nuovo record osservato è un singolo oggetto |
| `artFront` | `doc.cardImage` | Immagine frontale della stampa |
| `artBack` | `doc.reverse.cardImage` | Immagine del retro, se disponibile |
| `variantOf` | Non identificato con certezza | La nuova risposta espone anche `card.defaultCardPrinting`, ma non è dimostrato che sia equivalente |
| `reprintOf` | Non identificato con certezza | Nessuna corrispondenza certa rilevata |

Le vecchie relazioni Strapi con forma `{ data, attributes }` non sono più presenti con quella struttura: i valori sono restituiti direttamente come oggetti o array incorporati.

## 6. Varianti e ristampe

La nuova API espone esplicitamente tre informazioni distinte:

- `printingType`: categoria generale della stampa;
- `variantType`: tipo specifico di variante;
- `isDefault`: indica se il record è la stampa predefinita.

I valori osservati per `printingType` sono:

| Valore | Etichetta italiana nei filtri | Conteggio |
|---|---|---:|
| `standard` | Originale | 2.592 |
| `reprint` | Ristampa | 151 |
| `variant` | Variante | 8.002 |
| `all` | Tutte le stampe | 10.745 |
| `default` | Default | 2.606 |

`all` è il totale delle tre categorie (`standard`, `reprint`, `variant`). `default` è un filtro separato e non coincide con `standard`.

`variantType` fornisce un dettaglio ulteriore: nei record di prova sono comparsi, tra gli altri, `standard`, `hyperspace-foil`, `weekly-play`, `gift-box`, `convention-exclusive` e `movie-promo`.

Nel campione `get 2-retry.json`:
- i record con `printingType=variant` avevano `isDefault=false`;
- i record originali/predefiniti osservati avevano `isDefault=true`;
- `card.defaultCardPrinting` era presente come riferimento alla stampa predefinita.

La risposta può quindi contenere più record di stampa associati alla stessa carta. `card.defaultCardPrinting` è un dato rilevante del nuovo modello, ma non va automaticamente considerato equivalente ai vecchi campi `variantOf` o `reprintOf`: la relazione esatta non è stata verificata su tutte le casistiche.

## 7. Testi e localizzazione

I testi principali della carta sono ora dentro `card`:

- `abilityText_html`
- `auxiliaryText_html`

Nei record analizzati sono già restituiti come HTML. Sono presenti anche campi localizzati per lingua (ad esempio `it`, `en`, `de`, `fr`, `es`) in alcune strutture del record, in particolare nei dati di stampa e nei riferimenti correlati.

Il parametro `locale` seleziona la lingua della risposta. Nel materiale esaminato è stato usato `locale=it`.

Non è stata verificata una corrispondenza uno-a-uno tra tutti i vecchi campi di testo (`text`, `textStyled`, `deployBox`, `deployBoxStyled`, eventuali testi dell'azione epica) e i nuovi campi HTML. In particolare, `auxiliaryText_html` non è dimostrato come equivalente universale di `deployBoxStyled`.

## 8. Immagini

La vecchia API utilizzava oggetti immagine in formato Strapi e il dominio CDN `cdn.starwarsunlimited.com`.

La nuova API restituisce direttamente un oggetto immagine, con campi osservati come:

- `url`
- `thumbnailURL`
- `sizes`
- `filename`
- `mimeType`
- `width`
- `height`

Le dimensioni disponibili nel campione includono `thumbnail`, `w200` e `w400`.

Il nuovo dominio CDN osservato è:

```text
cdn.svc.asmodee.net/production-payload-swu/
```

L'immagine frontale della stampa si trova in `doc.cardImage`. L'immagine del retro, quando presente, si trova in `doc.reverse.cardImage`.

Il retro non contiene necessariamente un'immagine per ogni tipo di carta: nei campioni esaminati era presente per alcuni leader, ma non per alcune basi e carte `other`.

## 9. Endpoint dei filtri

La nuova API separa le opzioni dei filtri dall'elenco delle carte:

```http
GET https://back.starwarsunlimited.com/api/card-database/filters?locale=it
```

La risposta analizzata comprende queste categorie:

- `aspects`
- `printingType`
- `sets`
- `cardTypes`
- `rarity`
- `variantTypes`
- `traits`
- `arena`
- `formats`
- `keywords`
- `artists`
- `cost`
- `power`
- `hp`
- `locale`
- `legibility`
- `collection`

Gli elementi dei filtri possono includere etichetta, valore, conteggio, identificativo e altre informazioni. Per `printingType`, ad esempio, la risposta distingue i valori `default`, `all`, `standard`, `reprint` e `variant`.

## 10. Riepilogo dei cambiamenti

In sintesi, la nuova API cambia in questi punti:

1. **Dominio ed endpoint:** il database carte passa da `admin.starwarsunlimited.com/api/card-list` a `back.starwarsunlimited.com/api/card-database/cards`.
2. **Formato della risposta:** da `data[].attributes` a tre gruppi (`leaders`, `bases`, `other`), ciascuno con `docs` e paginazione.
3. **Paginazione:** i metadati e il limite sono separati per gruppo.
4. **Struttura dei dati:** ogni elemento rappresenta una stampa e contiene un oggetto `card` con i dati comuni.
5. **Relazioni:** le relazioni Strapi vengono sostituite da oggetti e array incorporati.
6. **Campi:** diversi valori sono stati rinominati o spostati, soprattutto dentro `card`.
7. **Stampe:** `printingType`, `variantType`, `isDefault` e `defaultCardPrinting` espongono informazioni specifiche sulle stampe.
8. **Testi:** i campi HTML sono restituiti dentro `card`.
9. **Immagini:** cambiano struttura, posizione e dominio CDN.
10. **Filtri:** le opzioni sono disponibili attraverso un endpoint dedicato.

## 11. Limiti delle informazioni disponibili

Non è stata individuata una documentazione pubblica per sviluppatori che specifichi il contratto degli endpoint del backend ufficiale. Le informazioni tecniche di questo documento derivano quindi dalle risposte effettivamente osservate.

Restano non verificate:
- l'equivalenza esatta di tutti i campi testuali vecchi e nuovi;
- la corrispondenza completa dei vecchi campi `variantOf` e `reprintOf`;
- il comportamento di tutte le combinazioni possibili di filtri;
- eventuali differenze di campi tra tutte le categorie e tutte le stampe.

Riferimenti pubblici per l'uso del database sul sito:
- https://www.starwarsunlimited.com/card-database
- https://starwarsunlimited.com/it/support

Queste pagine descrivono il database dal punto di vista dell'utente, non costituiscono una specifica tecnica pubblica dell'API.
