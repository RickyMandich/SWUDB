# Analisi: pagina delle varianti e footer legale (piani 43 e 44)

## 1. Pagina di una variante (piano 43)

**Oggi.** Se apri l'indirizzo di una variante (per esempio una Hyperspace o una promo), il sito ti rimanda alla pagina della carta base, e le altre versioni sono solo immagini con una didascalia, non cliccabili.

**Cosa vuoi.** L'indirizzo di una variante mostra **quella variante** in primo piano (immagine, espansione e numero, artista, data). La carta base finisce tra le "Altre versioni", insieme alle altre varianti, e ogni versione è un **link** alla sua pagina.

**Come lo faccio.**
- L'indirizzo resta `/carte/{espansione}/{numero}`: hai confermato che espansione e numero identificano una sola stampa, quindi non servono parametri aggiuntivi.
- La pagina mostra la stampa dell'indirizzo. Le cose che appartengono alla **carta in sé** restano legate alla carta base: i mazzi che la usano, la lista desideri (i desideri sono sempre sulla carta base, come oggi), e i dati di gioco (testo, costo, aspetti...) che sono gli stessi in tutte le stampe.
- "Altre versioni" elenca tutte le stampe della stessa carta tranne quella che stai guardando: prima la base (etichetta "Versione base"), poi le varianti. Ogni elemento è un link con immagine, tipo di variante e codice espansione-numero.
- Il redirect 301 verso la base sparisce. Chi aveva un vecchio link a una variante ora vede la variante, non la base: è quello che vuoi.
- I link dentro il sito a mazzi, collezione e mail restano come sono: puntano alle carte base.

## 2. Footer legale (piano 44)

**Cosa serve.** Un footer in tutte le pagine (con e senza login) con:
- "Sito fan made, non affiliato né approvato dagli autori o dai titolari del gioco Star Wars: Unlimited" e il rimando ai marchi dei rispettivi proprietari;
- link a **Privacy policy (GDPR)**, **Cookie policy** e **Note legali**;
- in fondo, la **versione del sito** (`1.1.9` oggi).

**Cosa raccoglie davvero il sito** (guardato nel codice): nome, email e password degli utenti registrati; mazzi, collezione, desideri e prestiti che l'utente inserisce; cookie di sessione e di protezione (CSRF), cioè solo **cookie tecnici**: nessun analytics, nessuna pubblicità. Le email partono dal nostro server. I testi delle pagine legali si basano su questo e vanno riletti da te.

**Titolare del trattamento.** Come scelto, "unlimiteddb". Il GDPR richiede però anche un modo per contattare il titolare: metto l'indirizzo in una variabile (`LEGAL_CONTACT_EMAIL` nel `.env`), così non scrivo un indirizzo inventato. **Finché non la imposti le pagine mostrano il testo "contatto non ancora impostato"**: va impostata prima di considerare le pagine definitive.

**Font in locale.** Oggi il font Figtree arriva da `fonts.bunny.net`, cioè ogni visitatore fa una richiesta a un sito esterno (e il suo IP arriva a terzi): per il GDPR è proprio il tipo di cosa da evitare. Lo scarico con il pacchetto `@fontsource/figtree` e lo includo nella build: i file stanno sul nostro server.

**Altre richieste esterne trovate.**
- La pagina delle statistiche di un mazzo carica Chart.js da `cdnjs.cloudflare.com`. Nel progetto c'è già la stessa versione (4.4.0) in `public/vendor/bladewind/js/chart.js`: la uso da lì.
- Il componente testo di BladeWind può caricare l'editor Quill da `cdn.jsdelivr.net`, ma nessuna pagina del sito lo usa: lo lascio, e lo scrivo nel README come cosa da non attivare senza copiarlo in locale.

Dopo questo piano, **nessuna pagina** del sito fa richieste a domini esterni (le immagini delle carte sono salvate da noi).

## Rischi e cose da sapere
1. I testi legali non sono una consulenza legale: li scrivo in modo ragionevole e coerente con quello che il sito fa, ma vanno riletti da te (o da un legale) prima di considerarli definitivi.
2. Con le varianti in primo piano, alcune pagine avranno meta tag (titolo, immagine di anteprima) della variante: è voluto.
3. Il numero di versione nel footer viene da `APP_VERSION` (`.env-overrides`, aggiornato dai tuoi script di commit).

## File toccati
Piano 43: `CardController`, `resources/views/cards/show.blade.php`, test delle carte, README. Piano 44: layout `app` e `guest`, nuovo componente footer, controller e viste delle tre pagine, rotte, `config/app.php`/`config/legal.php`, `.env.example`, `package.json`, `resources/css/app.css`, `statistics.blade.php`, test, README.
