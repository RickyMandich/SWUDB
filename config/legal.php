<?php

/*
| Dati usati dalle pagine legali (privacy, cookie, note legali) e dal footer (piano 44).
*/

return [
    // Titolare del trattamento (GDPR): il nome del progetto
    'controller' => env('LEGAL_CONTROLLER', 'unlimiteddb'),

    // Contatto per l'esercizio dei diritti (accesso, cancellazione...). Impostalo nel .env: vuoto = la pagina lo dice
    'contact_email' => env('LEGAL_CONTACT_EMAIL'),

    // Data di ultimo aggiornamento dei testi: da cambiare quando si modificano le pagine
    'updated_at' => '2026-12-19',
];
