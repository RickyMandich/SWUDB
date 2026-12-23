# Piano 46: miniature delle immagini

## Problema
Griglie, righe e copertine scaricavano le immagini originali (PNG fino a 1000 px, circa 400 KB) per mostrarle molto più piccole, e `/storage/` non aveva una scadenza di cache.

## Soluzione
1. Miniature WebP con lato lungo 420 px in `thumbs/cards/...`, con l'originale come ripiego.
2. Creazione durante lo scan e comando `cards:thumbnails` per quelle esistenti, lanciato dal deploy.
3. `expires 30d` su `/storage/` in nginx.
4. `Dockerfile`: GD con JPEG e WebP.
