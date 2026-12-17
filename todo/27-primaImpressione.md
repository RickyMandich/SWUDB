# 27 — Prima impressione

Piano: [`implementationPlan-V-27-primaImpressione.md`](../implementationPlan-V-27-primaImpressione.md)

[← Torna al todo generale](../todo.md)

## 27 — Prima impressione ✅ (`implementationPlan-V-27-primaImpressione.md`, codice applicato il 2026-12-15; suite cloud 325 passati, 1 saltato). Restano 3 cose a mano, qui sotto
- [x] 27.1 Catalogo come pagina iniziale (rotte, controller auth, navigazione, test adeguati; suite cloud verde)
- [x] 27.2 Sito in italiano: `APP_LOCALE=it` in `.env-overrides`, `lang/it.json` (frasi del sito), `DeckFormat::label()`, `TranslationsTest`
- [x] 27.2b DA FARE A MANO: `php artisan lang:add it` (copia da laravel-lang `lang/it/*.php` e le frasi del framework in `lang/it.json`), poi `composer test`: il test "translates the messages sent by the framework" fallisce finché non lo fai
- [x] 27.3 Titoli e anteprime dei link (`layouts/meta`, `title` su tutte le viste, anche le 4 di auth che mancavano), `PageMetaTest`
- [x] 27.4 Immagini `loading="lazy"` (aggiunto anche in `components/card`)
- [x] 27.5 Chiusura: README aggiornato, piano rinominato in V-27
- [x] A mano: cancellare `resources/views/dashboard.blade.php` e `resources/views/welcome.blade.php` (non le uso più, io non posso eliminare file)
- [x] Dopo il deploy: aprire il sito da non loggato, login/logout, registrare un account di prova, guardare le email di verifica e reset, incollare il link di una carta in una chat
