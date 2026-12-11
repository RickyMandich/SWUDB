# Implementation plan 17 — Ricerca del bot ad album

> Parte dell'indice [`implementationPlan-ricostruzioneUnlimitedDB.md`](implementationPlan-ricostruzioneUnlimitedDB.md). Data: 2026-12-10.

## In parole semplici
Oggi `/search luke` manda solo la prima carta trovata. Dopo:
- **nessuna carta**: messaggio di avviso (come oggi);
- **una carta**: la foto (come oggi);
- **più carte**: un album con le prime 5 immagini e sotto un messaggio con l'elenco (nomi e link) e i pulsanti ◀ ▶.
  Premendo un pulsante l'album vecchio viene cancellato e arriva la pagina nuova (scelta dell'utente).

> **Stato (2026-12-11):** Step 1–4 fatti e testati con Telegram simulato. Step 5: webhook registrato con `callback_query` (verificato con `getWebhookInfo`); resta la prova di `/search` e dei pulsanti.

## Step 1 — `TelegramService`
Nuovi metodi: `sendMediaGroup`, `deleteMessages`, `answerCallbackQuery`.

## Step 2 — `/search` (`TelegramController`)
- Solo carte originali, nell'ordine standard del sito.
- Testo cercato, pagina corrente e id dei messaggi stanno in cache per 7 giorni: nel pulsante entrano al massimo 64 byte, quindi porta solo un codice e il numero di pagina.
- Carte senza immagine: restano nell'elenco ma non nell'album. Se Telegram non riesce a scaricare le immagini (es. in locale) resta l'elenco con i link.

## Step 3 — Pulsanti (`callback_query`)
Il webhook riconosce la pressione dei pulsanti, risponde a Telegram, ignora i doppi tocchi e avvisa se la ricerca è scaduta.

## Step 4 — Test
`tests/Feature/Telegram/TelegramWebhookTest.php` con richieste simulate (nessun messaggio vero).

## Step 5 — Dopo il deploy (a mano, obbligatorio)
Il webhook è registrato solo per i messaggi: senza questo passo i pulsanti non fanno nulla. Sulla VM:
```bash
cd ~/sites/unlimiteddb
TOKEN=$(grep '^TELEGRAM_BOT_TOKEN=' .env | cut -d= -f2- | tr -d '"')
SECRET=$(grep '^TELEGRAM_WEBHOOK_SECRET=' .env | cut -d= -f2- | tr -d '"')
curl -F "url=https://unlimiteddb.mandich.dev/telegram/webhook" -F "secret_token=$SECRET" -F 'allowed_updates=["message","callback_query"]' "https://api.telegram.org/bot$TOKEN/setWebhook"
curl "https://api.telegram.org/bot$TOKEN/getWebhookInfo"
```
Poi provare `/search luke` e i pulsanti. A prova fatta, rinominare il file in `implementationPlan-V-17-botRicercaAlbum.md`.
