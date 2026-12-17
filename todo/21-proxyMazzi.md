# 21 — Proxy

Piano: [`implementationPlan-V-21-proxyMazzi.md`](../implementationPlan-V-21-proxyMazzi.md)

[← Torna al todo generale](../todo.md)

## 21 — Proxy ✅ `implementationPlan-V-21-proxyMazzi.md` (chiuso il 2026-12-11)
- [x] Step 1 Migration `2026_12_11_100000_create_proxy_cards_table`, modello `ProxyCard` e `User::proxyCards()` (la relazione mancava: aggiunta il 2026-12-11)
- [x] Step 2 `DeckGapCalculator` con le fonti vere → proxy (poi prestiti) e la chiave `proxy`
- [x] Step 3 `ProxyController::adjust` e rotta `PATCH /proxy` (`proxy.adjust`)
- [x] Step 4 `DeckController::gap`: `proxy` nelle quantità e nel riepilogo
- [x] Step 5 Vista: pulsante "Proxy +1" in `gap-actions`, tessera "Proxy", sezione "Coperte da proxy" con "−1 proxy"
- [x] Step 6 Test: `tests/Feature/Proxy/ProxyTest.php` e i casi sulle proxy in `DeckGapCalculatorTest`
- [x] Step 7 README (database, rotte, carte mancanti) e `todo.md` (2026-12-11)
- [x] Suite rilanciata da host il 2026-12-11: 260 passati, 1 saltato, nessun fallito; piano rinominato in `implementationPlan-V-21-proxyMazzi.md`
