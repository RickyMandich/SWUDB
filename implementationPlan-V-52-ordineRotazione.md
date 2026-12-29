# Piano 52: ordine per rotazione o per espansione

## Analisi

I giocatori tengono la collezione soprattutto in due modi, quindi le liste devono poter seguire entrambi:

- **Per rotazione** (default): prima la rotazione più vecchia; dentro la stessa rotazione i set sono mescolati, nell'ordine di default delle carte.
- **Per espansione**: un set alla volta, dal più vecchio, per numero di carta.

Il toggle sta sulle carte mancanti di un mazzo (pagina e testo), sulla lista desideri (pagina e testo) e sul mazzo in ogni sua forma (pagina, sideboard, editor, probabilità di pescata, confronto, export, API). La scelta viene ricordata. Catalogo e collezione non cambiano.

## Passi

1. `app/Enums/CardOrder.php`: i due ordini, lettura di `?ordine=` (ricordato in sessione), ordinamento di una collection e di un mazzo.
2. `CardBuilder::orderByCardOrder()` per le query paginate (desideri).
3. Controller e servizi: applicare l'ordine scelto.
4. Componente `<x-card-order-toggle>` nelle viste; nell'editor il cambio avviene senza ricaricare, per non perdere le modifiche.
5. Test, README, `todo.md`, `todo/52-ordineRotazione.md`.
