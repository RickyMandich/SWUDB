# Piano 43: pagina di una variante in primo piano

Analisi: [`analisi-variantiFooter.md`](analisi-variantiFooter.md) · Todo: [`todo/43-variantiInPrimoPiano.md`](todo/43-variantiInPrimoPiano.md)

1. `CardController::show`: niente redirect; `$card` = la stampa dell'indirizzo (originale se espansione+numero ne hanno più di una, come oggi), `$base` = carta base (`$card` stessa o `originalCard`). Mazzi che la usano e desideri si calcolano su `$base`; `$versions` = base + varianti della base senza `$card`, base per prima poi per `variant_code`, espansione, numero.
2. `cards/show.blade.php`: immagini, nome, artista, data, snippet dalla stampa mostrata; pulsanti desideri su `$base->id`; blocco "Altre versioni" con link (`route('cards.show')`), etichetta "Versione base" per l'originale.
3. Test: aggiornare quelli che si aspettano il 301 (`CardUsageTest` e simili), nuovi test: variante in primo piano, base tra le altre versioni, desideri e mazzi sulla base, link tra versioni.
4. README e todo.
