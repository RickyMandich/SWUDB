# Piano 53: PDF delle proxy e token personali

## Analisi

Dalla pagina delle carte di un mazzo si scarica un PDF da stampare con le carte che non hai.

- Fogli A4, 9 carte in formato reale (63×88 mm), segni di taglio; una carta per ogni copia che serve.
- Di default entrano tutte le carte che non possiedi davvero. Tre caselle tolgono quelle di cui hai già una proxy, quelle in prestito, quelle impegnate in altri mazzi montati. Filtro per rarità.
- Le carte a due facce (leader) escono come due carte, da mettere schiena contro schiena.
- Si possono aggiungere i segnalini ufficiali del catalogo e i propri token.
- Token personali: ognuno carica le sue immagini (pagina "I miei token"), con la proporzione di una carta (63×88, in verticale o in orizzontale). Li vede solo chi li ha caricati.
- Il PDF si crea nel browser (`pdf-lib`): la VM non fa lavoro in più.

## Passi

1. Tabella `custom_tokens`, modello, relazione su `User`; all'eliminazione dell'utente si cancellano anche i file.
2. `CustomTokenImage`: controllo della proporzione e salvataggio in JPEG a 744×1039 (300 dpi).
3. Pagina "I miei token" (`/token`): carica, elenco, elimina; massimo 50 a testa.
4. Limite di upload di PHP nel `Dockerfile`.
5. Riquadro "Stampa proxy" nella pagina delle carte del mazzo e `resources/js/proxy-print.js`.
6. Informativa privacy, test, README, `todo.md`, `todo/53-stampaProxy.md`.
