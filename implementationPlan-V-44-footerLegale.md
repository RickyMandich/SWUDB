# Piano 44: footer legale, pagine GDPR, font in locale

Analisi: [`analisi-variantiFooter.md`](analisi-variantiFooter.md) · Todo: [`todo/44-footerLegale.md`](todo/44-footerLegale.md)

1. **Font in locale**: `npm i @fontsource/figtree`; import di 400, 500 e 600 (latin e latin-ext) in `resources/css/app.css`; via i `<link>` a `fonts.bunny.net` dai layout `app` e `guest`.
2. **Chart.js in locale**: `statistics.blade.php` usa `asset('vendor/bladewind/js/chart.js')` (stessa versione 4.4.0) al posto di cdnjs.
3. **Configurazione**: `config/legal.php` (`controller` = `unlimiteddb`, `contact_email` da `LEGAL_CONTACT_EMAIL`, data di ultimo aggiornamento); `config('app.version')` da `APP_VERSION`; `.env.example`.
4. **Footer**: componente `x-site-footer` incluso in `layouts/app` e `layouts/guest`: disclaimer fan made, link alle tre pagine, versione.
5. **Pagine**: `LegalController` + rotte pubbliche `/privacy`, `/cookie`, `/note-legali` e viste in `resources/views/legal/`.
6. **Test**: footer presente nelle pagine, versione, tre pagine rispondono 200 e contengono i riferimenti, nessun riferimento a domini esterni nei layout (bunny, cdnjs).
7. README (richieste esterne, variabile `LEGAL_CONTACT_EMAIL`, pagine legali) e todo.
