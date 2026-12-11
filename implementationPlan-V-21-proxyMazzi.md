# Piano 21 — Proxy

## Obiettivo
Tracciare le proxy dell'utente e farle contare come copie nel confronto mazzo/collezione (`decks.gap`).

## Decisioni (dall'utente, 2026-12-11)
- Le proxy sono **per utente**, non per mazzo: una proxy sopravvive al mazzo e si riusa in seguito.
- Coprono le copie mancanti.
- Quando un mazzo è montato (`assembled`) le sue copie sono **impegnate** anche per le proxy, come per le carte vere.
- Restano **fuori** dall'export e dall'import dei mazzi (il formato JSON ufficiale non le prevede).
- Si gestiscono da `decks.gap`.

## Modello dati
Tabella `proxy_cards`: `id`, `user_id` (FK, cascade), `card_id` (FK su `cards.id`, cascade; sempre la carta **originale**, una proxy non ha varianti), `quantity` (`unsignedSmallInteger`), timestamp, `UNIQUE(user_id, card_id)`. Modello `ProxyCard`. Quantità 0 = riga eliminata (come `collection_cards`).

## Calcolo (`DeckGapCalculator`)
Per ogni carta originale del mazzo ci sono tre fonti di copie: vere (collezione, varianti incluse), proxy e, dal piano 22, prestiti. Le copie impegnate dagli altri mazzi montati si sottraggono **nell'ordine vere → proxy → prestiti** (si consumano prima le vere; solo se non bastano si passa alle proxy, poi ai prestiti). Le copie libere così ottenute coprono la richiesta del mazzo nello stesso ordine.
Il risultato mantiene le chiavi esistenti (`present` = copie vere, `missing`, `reservedElsewhere`) e aggiunge `proxy` (copie coperte da proxy). Senza proxy il risultato è identico a prima: i test esistenti restano validi.
Limite noto: l'assegnazione tra vere e proxy delle copie impegnate altrove è una convenzione di visualizzazione (non si sa quali copie fisiche stanno in quale mazzo).

## Interfaccia
- `PATCH /proxy` (`proxy.adjust`, auth + verified), `ProxyController::adjust`: `card_id` (esistente, solo originale) e `delta` (intero non nullo, da -65535 a 65535); applica la differenza con minimo 0 e massimo 65535, elimina la riga a 0; risposta JSON con il nuovo totale. Si usa un delta e non un valore assoluto per lo stesso motivo del piano 20.
- Sulle righe di "Mancanti" e "Impegnate altrove" il pulsante "Proxy" aggiunge 1 proxy.
- Nuova tessera "Proxy" nel riepilogo; modalità "presenti": sezione "Coperte da proxy" con le copie coperte e un pulsante "−1 proxy" per riga.

## Step
1. Migration e modello `ProxyCard`; `User::proxyCards()`.
2. `DeckGapCalculator` con le tre fonti (per ora due) e la chiave `proxy`.
3. `ProxyController` e rotta.
4. `DeckController::gap`: `proxy` nelle quantità e nel riepilogo.
5. Vista: pulsante in `gap-actions`, tessera, sezione.
6. Test: `tests/Feature/Proxy/ProxyTest.php` (delta, minimo 0, tetto, utenti separati, ospiti, solo originali) e nuovi casi in `DeckGapCalculatorTest` (le proxy coprono le mancanti, impegnate dai mazzi montati, le proxy non contano in `present`, un altro utente non le usa).
7. README (database, rotte, delta), `todo.md`, rinomina in `implementationPlan-V-21-proxyMazzi.md`.
