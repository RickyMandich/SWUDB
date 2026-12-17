# Piano 40 — Condivisione dei mazzi

## Analisi (in parole semplici)

Solo i mazzi **pubblici** si possono condividere. Nella pagina del mazzo compare un riquadro "Condividi":

- **Condividi**, che sul telefono apre il menu di condivisione del sistema (dove non esiste, il pulsante non si vede);
- **Copia link**;
- scorciatoie per **Telegram**, **WhatsApp** e **X**.

Il link punta sempre all'**ultima versione** del mazzo, anche se in quel momento stai guardando una versione vecchia (`/mazzo/{utente}/{mazzo}`), così chi lo riceve vede il mazzo aggiornato.

Incollando il link in Telegram, Discord o WhatsApp compare l'**anteprima**: titolo del mazzo, formato, autore, leader e base nel testo, e come immagine l'arte del leader. Il layout sa già scrivere queste informazioni (`og:*`, `$image`), quindi basta passarle.

Un mazzo privato non mostra i pulsanti e dice "Rendilo pubblico per poterlo condividere" al proprietario; il suo link non ha anteprima.

## Passi

1. `decks/show`: passare al layout `image` (arte del primo leader, se c'è) e una descrizione con formato, autore, leader e base.
2. Partial `decks/partials/share.blade.php` (Alpine): pulsanti, `navigator.share` solo se esiste, copia con `navigator.clipboard`, link `t.me/share/url`, `wa.me/?text=` e `x.com/intent/post`.
3. Test: pulsanti e meta `og:image` sul mazzo pubblico, assenza sul privato.
4. README, `todo/40-condivisioneMazzi.md`, `todo.md`.
