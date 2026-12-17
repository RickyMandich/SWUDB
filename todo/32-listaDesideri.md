# 32 — Lista desideri

Piano: [`implementationPlan-V-32-listaDesideri.md`](../implementationPlan-V-32-listaDesideri.md)

[← Torna al todo generale](../todo.md)

## 32 — Lista desideri ✅ (`implementationPlan-V-32-listaDesideri.md`, codice applicato il 2026-12-16; vedi la suite del branch `sviluppo` per l'esito)
- [x] 32.1 Migrazione `2026_12_15_100000_create_wishlist_cards_table`, `WishlistCard` (con `forgetFor`), `User::wishlistCards()`
- [x] 32.2 `CollectionController::add` e `update` tolgono la riga dei desideri; risposta con `wishlist_removed`
- [x] 32.3 `WishlistController` (`index`, `adjust`) e rotte `/desideri`
- [x] 32.4 Vista `wishlist/index.blade.php` (con lista da copiare), pulsante nella scheda carta, voce "Desideri" in navigazione
- [x] 32.5 Test `WishlistTest` e quattro test in `CollectionTest`
- [x] 32.6 README; la voce "Wishlist" del backlog non c'era (era già stata tolta)
- [x] Dopo il deploy: `php artisan migrate` (nuova tabella `wishlist_cards`; dal deploy lo fa `post-deploy.sh`)
- [x] A mano: aggiungere una carta ai desideri dalla sua scheda, comprarne una variante dalla lista, copiare la lista
