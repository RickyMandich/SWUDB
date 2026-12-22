# Piano 45: pagina "Ristampe" e footer sempre in fondo

Todo: [`todo/45-ristampe.md`](todo/45-ristampe.md)

## Analisi (in parole semplici)

**Footer.** Nelle pagine con poco contenuto il footer si ferma subito sotto il contenuto e lascia un vuoto sotto. La pagina è alta almeno quanto lo schermo, ma nulla spinge il footer in basso. Basta far allargare la parte centrale: il footer va in fondo allo schermo, e nelle pagine lunghe resta in fondo alla pagina (non è fisso sopra il contenuto). Vale per le pagine normali e per quelle di accesso/registrazione.

**Ristampe.** L'importazione non salva alcun legame tra una ristampa e la carta originale: nel database sono due carte distinte. Per riconoscerle si confrontano nome, sottotitolo, tipo, costo, potenza e vita (due carte con lo stesso nome ma statistiche diverse restano diverse). Le varianti sono invece già collegate alla loro carta base. Non serve toccare il database né rifare lo scan.

## Scelte fatte (da correggere se non ti tornano)

- "Set base" = espansioni principali con almeno una carta originale (come nel completamento dei set); sottoinsiemi come i token contano dentro il set principale.
- Un set elenca ogni carta che ha una stampa lì e almeno una in un altro set, **promo comprese**. La casella "Solo tra set base" toglie le promo.
- Le varianti dello stesso set (Hyperspace ecc.) non contano come ristampa.
- I segnalini sono esclusi.
- Pagina pubblica `/ristampe`, voce di menu "Ristampe".

## Passi

1. Footer: `layouts/app` e `layouts/guest` a colonna, contenuto che occupa lo spazio libero.
2. Servizio `app/Services/ReprintFinder.php`.
3. `ReprintController`, rotta `reprints.index`, vista `cards/reprints.blade.php`, voci di menu.
4. Test Pest.
5. README e todo.
