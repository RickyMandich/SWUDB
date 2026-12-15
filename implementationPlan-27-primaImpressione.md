# Piano 27 — Prima impressione

## Analisi (in parole semplici)

Chi apre il sito finisce sul login, la Dashboard è vuota, login, profilo, errori ed email sono in inglese, tutte le
pagine hanno lo stesso titolo e l'elenco carte scarica subito tutte le immagini.

Deciso: si va dritti al catalogo; il sito resta pubblico e la registrazione aperta.

## Passi

### 1. Catalogo come pagina iniziale
- `routes/web.php`: `/` rimanda a `cards.index`; la rotta `dashboard` sparisce, `/dashboard` rimanda a `/carte` (per i segnalibri).
- Controller in `app/Http/Controllers/Auth/`: dove oggi si va a `dashboard` si va a `cards.index`.
  Dopo la registrazione si va alla pagina "verifica la tua email" (`verification.notice`), altrimenti l'avviso non si vedrebbe.
- `layouts/navigation.blade.php`: il logo porta al catalogo, via le voci "Dashboard".
- Da eliminare: `resources/views/dashboard.blade.php` e `resources/views/welcome.blade.php` (non più usate).
- Test da adeguare: `ExampleTest`, `AuthenticationTest`, `EmailVerificationTest`, `RegistrationTest`.

### 2. Sito in italiano
- `.env-overrides`: `APP_LOCALE=it` (tracciato in Git e prevale su `.env`: nulla da cambiare sulla VM).
- `lang/it.json`: tutte le frasi `__()` delle viste, più quelle delle email di verifica e di reset password.
- `lang/it/`: `auth.php`, `passwords.php`, `pagination.php`, `validation.php` (con i nomi dei campi).
- Formati dei mazzi mostrati come "Premier", "Eternal", "Twin Suns" (oggi "twin_suns"): metodo `DeckFormat::label()`.
- Test: ogni frase `__()` delle viste ha la sua traduzione.

### 3. Titoli e anteprime dei link
- `AppLayout` e `GuestLayout`: parametri `title` e `description` (più `image` per le carte).
- `layouts/app.blade.php` e `guest.blade.php`: `<title>Pagina · UnlimitedDB</title>`, `meta description`, tag Open Graph.
- Ogni vista passa il suo titolo; scheda carta e mazzo usano il nome e, per la carta, l'immagine.

### 4. Immagini caricate quando servono
- `loading="lazy"` sulle immagini di `components/card.blade.php`, `components/deck-card-row.blade.php`,
  `components/deck-cover.blade.php` e sulle varianti in `cards/show.blade.php`.

### 5. Chiusura
- Suite completa, README, `todo.md`, rinomina in `implementationPlan-V-27-primaImpressione.md`.

## Da controllare dopo il deploy
- Aprire il sito da non loggato, fare login e logout, registrare un account di prova.
- Guardare le email di verifica e reset.
- Incollare il link di una carta in una chat per vedere l'anteprima (il nome del sito viene da `APP_NAME` nel `.env`).
