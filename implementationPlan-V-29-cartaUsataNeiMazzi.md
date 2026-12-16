# Piano 29 — In quali mazzi è usata una carta

## Analisi (in parole semplici)

Nella scheda di una carta si vuole vedere in quali mazzi compare e con quante copie. Si contano solo le **ultime
versioni** dei mazzi e solo quelli che chi guarda può vedere (pubblici e propri). I mazzi contengono solo carte
originali, e la scheda di una variante rimanda già all'originale: basta cercare per l'id della carta mostrata.

Dipende dal piano 28 (scorciatoie `latestVersions` e `visibleTo`).

## Passi

### 1. `CardController::show` (`app/Http/Controllers/CardController.php`)
- Aggiungere `Request $request` ai parametri.
- Dopo il caricamento delle varianti:
  ```php
  $usedIn = Deck::latestVersions()->visibleTo($request->user())
      ->whereHas('cards', fn ($q) => $q->where('cards.id', $card->id));
  $decksCount = (clone $usedIn)->count();
  $decks = $usedIn->with(['user', 'leaders'])
      ->addSelect(['copies' => DeckCard::select('quantity')->whereColumn('deck_id', 'decks.id')->where('card_id', $card->id)])
      ->orderByDesc('copies')->latest('updated_at')->limit(12)->get();
  ```
  (la `addSelect` va preceduta da `select('decks.*')` per non perdere le colonne del mazzo).
- Passare `decksCount` e `decks` alla vista.

### 2. `cards/show.blade.php`
- Nuovo riquadro "Usata nei mazzi (N)" in fondo, prima di "Altre versioni": per ogni mazzo nome (link a `decks.show`), proprietario, formato, leader e `×copie`; se N supera 12 la riga "…e altri N−12".
- Con N = 0: "Nessun mazzo usa questa carta."

### 3. Test (`tests/Feature/Cards/CardUsageTest.php`)
- Conta una sola volta un mazzo con più versioni (solo l'ultima).
- Un mazzo privato di un altro utente non compare e non entra nel conteggio; il proprio privato sì.
- Le copie mostrate sono quelle del mazzo; l'ordine è per copie decrescenti.
- Dopo più di 12 mazzi compare "…e altri N".
- Titolo e pagina di una variante: il redirect all'originale resta (test esistente in `CardVariantsTest`).

### 4. Chiusura
Suite completa, README (scheda carta), `todo.md`, rinomina in `implementationPlan-V-29-cartaUsataNeiMazzi.md`.
