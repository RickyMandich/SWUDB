# 24 — Le proxy non coprono le mancanti

Piano: [`implementationPlan-V-24-proxyNonContano.md`](../implementationPlan-V-24-proxyNonContano.md)

[← Torna al todo generale](../todo.md)

## 24 — Le proxy non coprono le carte mancanti ✅ `implementationPlan-V-24-proxyNonContano.md` (codice applicato il 2026-12-12; verifiche confermate il 2026-12-14)
- [x] Step 1 `DeckGapCalculator`: le proxy non si sottraggono dalle mancanti; `proxy` = copie scoperte con una proxy libera; "impegnate altrove" solo copie vere
- [x] Step 2 `DeckController::gap`: vista "presenti" senza proxy
- [x] Step 3 Vista: via "Coperte da proxy", badge "Proxy utilizzabile ×N" con "−1 proxy", casella "Escludi quelle di cui ho una proxy", tessera "Proxy utilizzabili"
- [x] Step 4 Test aggiornati (`DeckGapCalculatorTest`, `DeckGapTest`, `ProxyTest`)
- [x] Step 5 README e `todo.md`
- [x] Rilanciare la suite da host (`composer test`)
- [x] Provare a mano nel browser: riga con proxy nelle mancanti e nella vista "Tutte", lista da copiare con e senza la casella
