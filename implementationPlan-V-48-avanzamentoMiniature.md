# Piano 48: avanzamento della generazione delle miniature

## Problema
`cards:thumbnails` parte in background dopo il deploy e non si vede a che punto è.

## Soluzione
1. Si calcolano prima le immagini da fare: se non ce ne sono, nessun messaggio.
2. Una riga di log per ogni immagine, con posizione e percentuale.
3. Un solo messaggio Telegram, modificato al massimo ogni 10 secondi, con espansione in corso e percentuale totale.
4. Alla fine il messaggio viene cancellato e ne arriva uno di riepilogo (così suona la notifica).
