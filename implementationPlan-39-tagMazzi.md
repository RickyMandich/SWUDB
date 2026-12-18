# Piano 39 — Tag dei mazzi

## Analisi (in parole semplici)

Ogni mazzo può avere fino a **5 tag** (Aggro, Control, Budget, Meta...) per dire che tipo di mazzo è.

- Esiste una **lista di tag di base**: Aggro, Control, Budget, Meta. Nessuno li può togliere.
- Chi modifica un mazzo può anche **scrivere tag suoi** (da 2 a 30 caratteri, separati da virgola). "aggro" e "Aggro" sono lo stesso tag.
- I tag personalizzati restano nella lista finché almeno un mazzo li usa; poi spariscono da soli.
- I tag valgono per **tutte le versioni** di un mazzo, come nome e visibilità. Una nuova versione o una copia partono con gli stessi tag.
- Nella lista `/mazzi` i tag compaiono sotto il formato, sulla riga di ogni mazzo, e c'è un filtro "Tag". Compaiono anche nella pagina del mazzo.
- Nel filtro e tra le scelte di modifica si vedono i tag di base, quelli del mazzo e quelli usati da mazzi pubblici: i tag scritti su un mazzo privato non si vedono a nessun altro.

## Passi

### 1. Database e modelli
- Migrazione `2026_12_18_100000_create_tags_table`: `tags` (`name`, `slug` unico in minuscolo, `is_default`) con i 4 tag di base inseriti nella migrazione stessa (vanno anche in produzione), e `deck_tag` (`deck_id`, `tag_id`, chiave primaria doppia, cascade).
- `Tag` con `decks()`, scope `selectable(Deck)` e `filterOptions(?User)`, `Tag::idsFromInput()` (id spuntati + nomi nuovi, massimo 5), `Tag::pruneUnused()`.
- `Deck::tags()`.

### 2. Controller
- `DeckController::update`: campi `tags[]` (id esistenti) e `new_tags` (testo); se i tag sono più di 5 errore sul campo `tags` (bag `settings`); sincronizza **tutte** le versioni e poi `pruneUnused()`.
- `createVersion` e `duplicate`: copiano i tag. `destroy`: `pruneUnused()`.
- `index`: filtro `tag`, `with('tags')`.

### 3. Viste
- `decks/edit`: nelle impostazioni, caselle dei tag e campo "Nuovi tag".
- `decks/index`: filtro "Tag" e badge sotto il formato. `decks/show`: badge sotto il titolo.

### 4. Test e documenti
- `tests/Feature/Decks/DeckTagTest.php`: tag su tutte le versioni, limite di 5, nome uguale a un tag di base o scritto in maiuscolo, pulizia dei tag non più usati, copia in nuova versione, filtro in lista, tag di un mazzo privato non visibili ad altri.
- README e `todo/39-tagMazzi.md`; `todo.md` (voce tolta dal backlog).
