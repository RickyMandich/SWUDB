# Piano 47: layout del sito nelle pagine di errore

## Problema
Le pagine di errore erano quelle standard di Laravel, senza menu né footer.

## Soluzione
1. Errori 4xx: layout del sito (menu, footer) con un messaggio in italiano e il link al catalogo.
2. Errori 500 e 503: versione semplice senza menu e senza database, così si vede anche quando il database è giù.
3. `Route::fallback` nelle rotte web: anche per un indirizzo inesistente il menu sa chi è collegato.
4. `<main class="flex-1">` nel layout: mancava, e nelle pagine corte il footer non stava in fondo.
