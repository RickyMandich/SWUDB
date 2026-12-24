# Piano 49: mazzi aggiornabili da link

## Cosa deve fare
- Il mazzo importato da link ricorda il link e ha il pulsante "Aggiorna" (solo manuale).
- Il link di un mazzo di questo sito (pubblico o proprio) ne crea una copia collegata.
- Se l'aggiornamento cambia le carte nasce una nuova versione, altrimenti si avvisa che è già allineato.
- "Copia come nuovo mazzo" non porta con sé il collegamento; il proprietario può spuntare "Copia anche il collegamento".
- I mazzi importati prima di questo piano non hanno il link e restano così.

## Collegamento degli account
Non implementato: nessun sito importabile ha API documentate per modificare i mazzi (verificato il 2026-12-23).

## Passi
1. Migrazione: `decks.source_url`, `source_deck_id`, `source_synced_at`.
2. `DeckImporter`: riconosce i link del sito; lettura separata dal salvataggio.
3. Nuova versione spostata in `Deck::createNextVersion()`, usata anche dall'aggiornamento.
4. Rotta `decks.refresh`, pulsante, casella nella copia.
5. Test e README.
