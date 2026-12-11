# Implementation plan 18 — Test mancanti e verifiche rimaste

> Parte dell'indice [`implementationPlan-ricostruzioneUnlimitedDB.md`](implementationPlan-ricostruzioneUnlimitedDB.md). Data: 2026-12-10.

## In parole semplici
Raccoglie i punti rimasti aperti nei piani già chiusi: test che non sono mai stati scritti e controlli mai fatti.

> **Stato (2026-12-11):** Step 1–3 fatti.
> - Step 4: il file esportato da swudb.com è verificato (chiave `secondleader`, id a 3 cifre; l'export di questo sito ora usa 3 cifre). Resta l'import da link, che legge un altro formato (`secondLeader`): serve il link di un mazzo Twin Suns.
> - Step 5: lo script cerca un servizio chiamato `db`. Serve l'output di `cd ~/sites/riccardomandich && ls -a && docker compose ps -a`.

## Step 1 — Test dei validator di formato (ex 7.5bis)
`tests/Feature/Decks/DeckValidationTest.php`: carte contate per copie, leader e base mancanti, limite di copie, Data Vault (`JTL24`), rotazione di Premier, aspetti secondari di Twin Suns nei quattro casi.

## Step 2 — Test della collezione
`tests/Feature/Collection/CollectionTest.php`: accesso solo da loggati, quantità creata, aggiornata e cancellata a zero, valori non validi, ognuno vede solo le sue copie, varianti incluse.

## Step 3 — Verifiche sulle pagine dei mazzi (ex 7.6.6bis.6 e 7.6.7.4)
Con un browser automatico e dati di prova: copertine (Premier, Twin Suns, senza base, senza leader), tema scuro, telefono, filtri nell'editor, più di 30 risultati, "Azzera", avviso di modifiche non salvate.

## Step 4 — Export reale di swudb.com (ex 7.7.0bis)
Serve un file esportato da swudb.com di un mazzo Twin Suns, per controllare il nome della chiave del secondo leader e il formato degli id.

## Step 5 — `backup.sh` sulla VM
`riccardomandich` viene saltato anche se il suo database è acceso. Lo script sta fuori da questa repo. Sulla VM:
```bash
cd ~/sites/riccardomandich && docker compose ps --services
cat ~/scripts/backup.sh
```
Il nome del servizio del database deve coincidere con quello che lo script cerca.

A tutti gli step chiusi, rinominare in `implementationPlan-V-18-testEVerifiche.md`.
