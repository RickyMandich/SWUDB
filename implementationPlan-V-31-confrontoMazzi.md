# Piano 31 — Confronto tra mazzi e tra versioni

## Analisi (in parole semplici)

Due mazzi qualsiasi tra quelli visibili, oppure due versioni dello stesso mazzo, si confrontano affiancati:
carte in comune, carte solo in uno dei due, quantità diverse, curve dei costi. Una versione è un mazzo a tutti gli
effetti (riga di `decks`), quindi un solo meccanismo serve per entrambi i casi.

Si sceglie per id (`?a=12&b=15`). Dipende dal piano 28 (`visibleTo`).

Niente grafico con Chart.js: la curva dei costi si disegna con barre CSS, così la pagina non dipende da una CDN.

## Passi

### 1. Servizio `app/Services/DeckComparer.php`
`compare(Deck $a, Deck $b): array` con:
- `common`: carte presenti in entrambi, con le due quantità;
- `onlyA`, `onlyB`: carte presenti in uno solo;
- `changed`: carte in comune con quantità diverse;
- `sizeA`, `sizeB`: carte del mazzo (leader e base esclusi);
- `similarity`: `Σ min(qa, qb) / max(sizeA, sizeB)` in percentuale (stesso mazzo = 100);
- `leadersA/B`, `baseA/B`;
- `curveA/B`: carte per costo da 0 al massimo comune (leader e base esclusi).
Carte chiave per `id`, ordinate come l'ordinamento di default di `CardBuilder`.

### 2. `DeckController::compare` e rotta
- Rotta `GET /mazzi/confronto` (`decks.compare`), pubblica, dentro il gruppo `/mazzi`.
- `a` e `b` facoltativi: `Deck::findOrFail` e `Gate::authorize('view', ...)` su ciascuno (id inesistente → 404, mazzo privato altrui → 403).
- Elenco per i due menu a tendina: `Deck::visibleTo($user)->with('user')` ordinato per proprietario, nome, versione; etichetta `utente · nome vN`.

### 3. Vista `decks/compare.blade.php`
- Modulo GET con i due menu e "Confronta"; se manca `a` o `b` solo il modulo.
- Riepilogo (somiglianza, carte in comune, solo in A, solo in B); leader e base affiancati.
- Tabelle "Solo in A", "Solo in B", "Quantità diverse" e, richiudibile, "In comune".
- Curve dei costi affiancate con barre.

### 4. Punti d'ingresso
- `decks/versions.blade.php`: "Confronta con la precedente" su ogni versione che ne ha una (`a` = `previous_version_id`, `b` = id).
- `decks/show.blade.php`: pulsante "Confronta" (`a` = questo mazzo).
- `decks/index.blade.php`: link "Confronta mazzi".

### 5. Test
- `tests/Feature/Services/DeckComparerTest.php`: comuni, solo A/B, quantità diverse, somiglianza (stesso mazzo 100, mazzi senza carte in comune 0), leader e base fuori dai conteggi, curve.
- `tests/Feature/Decks/DeckCompareTest.php`: due mazzi pubblici ok; privato altrui 403; id inesistente 404; due versioni dello stesso mazzo; i menu non elencano mai i mazzi privati altrui.

### 6. Chiusura
Suite completa, README, `todo.md`, rinomina in `implementationPlan-V-31-confrontoMazzi.md`.
