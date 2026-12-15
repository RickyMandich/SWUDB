# Piano 26 — Correzioni urgenti ai mazzi

## Analisi (in parole semplici)

**Problema 1: la versione vecchia resta montata.** Il mazzo montato è uno solo, fisicamente. Quando si crea una
nuova versione, il segno "assemblato" resta sulla vecchia, che il sito conta poi come un secondo mazzo: le carte
della nuova risultano "impegnate altrove".

Correzione:
- creando una nuova versione, il segno "assemblato" passa alla nuova (come già succede per i prestiti);
- nel calcolo delle mancanti, le altre versioni dello stesso mazzo non contano mai come "altri mazzi";
- i mazzi già in questa situazione vengono sistemati da una migrazione.

**Problema 2: dopo la creazione un mazzo non si può gestire.** Nella pagina di modifica si aggiunge un riquadro
"Impostazioni del mazzo" per rinominarlo, cambiare formato e renderlo pubblico o privato, e un pulsante per
eliminarlo.

Regole:
- **nome** e **pubblico/privato** valgono per tutte le versioni;
- il **formato** vale solo per la versione attuale (le vecchie restano una fotografia);
- **eliminare** toglie tutte le versioni, con conferma. Cadono anche i prestiti segnati sul mazzo;
- cambiando nome cambia anche l'indirizzo del mazzo: i vecchi link non funzionano più;
- i nomi con `/`, `\`, `?` o `#` rompono gli indirizzi: vengono rifiutati anche alla creazione e nell'import.

## Passi

1. `app/Models/Deck.php`: `versionChain()` (versioni = stesso utente e stesso nome) e `nameRules()`.
2. `DeckController`: `createVersion` sposta "assemblato"; nuovi `update` e `destroy`; `store` usa `nameRules()`.
3. `DeckImportController`: usa `nameRules()`.
4. `DeckGapCalculator`: esclude le altre versioni del mazzo guardato.
5. Migrazione `2026_12_14_230000_move_assembled_to_latest_deck_version`.
6. Rotte `decks.update` (`PATCH /mazzo/modifica/{utente}/{mazzo}`) e `decks.destroy` (`DELETE`).
7. Vista `decks/edit`: riquadro impostazioni ed eliminazione.
8. Test `tests/Feature/Decks/DeckManagementTest.php`.
9. README, `todo.md`, rinomina del piano.
