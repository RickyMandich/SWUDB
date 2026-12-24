# Piano 50 — Sideboard nei mazzi

## Regole
- Premier ed Eternal: massimo 10 carte; niente leader e basi; il limite di copie vale per mazzo + sideboard insieme.
- Twin Suns: sideboard non ammessa.
- Le violazioni sono avvisi, come le altre regole: il salvataggio non si blocca.
- Le carte in sideboard contano tra quelle che servono (mancanti, lista da copiare, copie occupate dai mazzi assemblati, desideri).
- Statistiche, probabilità di pescata e somiglianza del confronto restano sul mazzo principale.

## Scelta tecnica
Tabella separata `deck_sideboard_cards` (deck_id, card_id, quantity) e relazione `Deck::sideboard()`.
`cards()` resta il mazzo principale: il codice che conta il mazzo non cambia.

## Step
1. Migration, relazione, copia della sideboard in nuove versioni e copie del mazzo.
2. Regole nei validator (trait condiviso).
3. Salvataggio dall'editor (`cards.*.sideboard`) e interfaccia dell'editor.
4. Pagina del mazzo, scheda carta ("usata nei mazzi"), confronto, API.
5. Import, aggiornamento da link, export.
6. Mancanti / presenti.
7. Test, README, `todo.md`, `todo/50-sideboard.md`.
