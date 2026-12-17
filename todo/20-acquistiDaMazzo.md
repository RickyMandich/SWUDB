# 20 — Acquisti dalle carte mancanti

Piano: [`implementationPlan-V-20-acquistiDaMazzo.md`](../implementationPlan-V-20-acquistiDaMazzo.md)

[← Torna al todo generale](../todo.md)

## 20 — Acquisti dalla pagina delle carte mancanti ✅ `implementationPlan-V-20-acquistiDaMazzo.md` (chiuso il 2026-12-11)
- [x] Step 1 `CollectionController::add` e rotta `POST /collezione/aggiungi` (`collection.add`): somma, tetto a 65535, transazione
- [x] Step 2 `DeckController::gap` passa `$variants` (varianti per carta originale)
- [x] Step 3 Componente `<x-gap-actions>` ("Comprata +1" con menu delle varianti) e script di `decks/gap.blade.php` (`fetch` e ricarica con scorrimento ricordato)
- [x] Step 4 Test in `CollectionTest` (somma, tetto, utenti separati, ospiti, quantità non valida, carta sconosciuta) e `DeckGapTest` (varianti nel menu, una variante comprata copre la mancanza, nessun pulsante dove non serve)
- [x] Step 5 README e `todo.md` (2026-12-11)
- [x] Suite rilanciata da host il 2026-12-11 (`test.log`): 260 passati, 1 saltato, 784 asserzioni, nessun fallito; piano rinominato in `implementationPlan-V-20-acquistiDaMazzo.md`
