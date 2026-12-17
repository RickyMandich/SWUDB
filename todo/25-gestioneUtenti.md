# 25 — Refactor gestione utenti

Piano: [`implementationPlan-V-25-gestioneUtenti.md`](../implementationPlan-V-25-gestioneUtenti.md)

[← Torna al todo generale](../todo.md)

## 25 — Refactor gestione utenti ✅ `implementationPlan-V-25-gestioneUtenti.md` (codice applicato il 2026-12-12; verifiche confermate il 2026-12-14)
- [x] Step 1 Nome utente unico (migration + validazione in registrazione, profilo, gestione utenti)
- [x] Step 2 Azioni: creazione con invito, modifica dati, reset password, verifica email, eliminazione; protezioni su se stessi e sull'ultimo admin
- [x] Step 3 Viste rifatte (elenco con ricerca e filtro, scheda a riquadri, creazione)
- [x] Step 4 `tests/Feature/Admin/UserManagementTest.php`, README, `todo.md`
- [x] Prima del push: controllare in produzione che non ci siano nomi doppi (`SELECT name, COUNT(*) FROM users GROUP BY name HAVING COUNT(*) > 1;`), altrimenti la migration fallisce
- [x] Rilanciare la suite da host (`composer test`)
- [x] Provare a mano: `php artisan migrate`, le pagine da telefono e in modalità scura, le email di invito e di reset
