# Piano 54 — Prezzi Cardmarket

## Analisi (in breve)

Il sito mostra quanto vale ogni carta secondo Cardmarket (media delle vendite degli ultimi 7 giorni, AVG7).

Scelte fatte:

- prezzi in una tabella a parte (`card_prices`), un prezzo per ogni stampa, nessuno storico
- se Cardmarket non dà un prezzo si tiene l'ultimo valido (con la sua data)
- aggiornamento ogni giorno alle 05:00, indipendente dallo scan; lo scan e `swu_hash` non cambiano
- abbinamento automatico, correggibile a mano da una pagina admin
- prezzi in: pagina carta, liste, mazzo, carte mancanti (con totale), nuova pagina "Valore della collezione"

Cosa abbiamo scoperto sui file Cardmarket (gioco 21, scaricabili senza chiave):

- il catalogo dà solo nome inglese, id prodotto e id espansione: niente numero di carta né variante
- le nostre carte sono in italiano: i nomi inglesi si recuperano dall'API ufficiale con `locale=en`
- nei primi set normale e foil sono lo stesso prodotto (due colonne di prezzo), nei successivi sono prodotti separati
- il prezzo non distingue la lingua della carta

Abbinamento: stesso nome inglese, espansione Cardmarket compatibile col set, ordine di creazione dei prodotti contro
ordine dei numeri. "Certo" se c'è un solo candidato, "dedotto" se scelto per ordine, altrimenti la carta resta senza prodotto.
Provato su 10.819 stampe di un progetto pubblico: 92% abbinate, 97% in accordo con il loro abbinamento (99,6% tra le certe).

## Passi

1. Migrazione: `card_prices` (una riga per carta), `cardmarket_products` (copia del catalogo, serve alla pagina admin) e `cardmarket_expansions` (quali nostri set usa ogni espansione Cardmarket, con i valori di partenza)
2. `CardmarketMatcher` (algoritmo puro), `EnglishCardNames` (API `locale=en`), `CardmarketPriceUpdater` (scarica, controlla, abbina, salva)
3. Comando `cards:prices` (`--rematch`), job per il pulsante admin, scheduler alle 05:00
4. Pagina admin `/admin/prezzi` (permesso `cards.manage`): stato, carte da controllare o senza prodotto, scelta a mano, set delle espansioni Cardmarket
5. Prezzi nelle viste
6. Pagina `/collezione/valore`
7. Test, README, `todo.md`, `todo/54-prezziCardmarket.md`
