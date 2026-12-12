# 25 — Refactor della gestione utenti

## Analisi
La gestione utenti ha solo elenco e modifica di ruoli/permessi, con grafica minima (in modalità scura titoli ed etichette senza colore).
Due problemi: `users.name` non è univoco (le rotte dei mazzi usano il nome) e chi ha `users.manage` senza essere admin non riesce a salvare la propria scheda.

Scelte dell'utente (2026-12-12): azioni 1–5 (modifica nome/email, mail di reset password, verifica email, eliminazione, creazione con invito); per i nomi basta una migrazione `unique`.

## Step 1 — Nome unico
- Migration `unique` su `users.name` (con doppioni già presenti la migration fallisce: vanno rinominati a mano).
- Regola `unique` in registrazione, profilo e gestione utenti (altrimenti il doppione darebbe un errore 500).
- `UserFactory`: nomi unici.

## Step 2 — Azioni
- Rotte sotto `admin/utenti` (permesso `users.manage`): crea, salva, scheda, aggiorna dati, aggiorna ruoli/permessi, reset password, reinvia verifica, segna verificata, elimina.
- Invito: notifica `UserInvitationNotification` con il link di scelta password (token del reset).
- `NewPasswordController`: chi imposta la password dal link ricevuto via mail ha l'email verificata.
- Protezioni: non ci si elimina da soli, non ci si toglie l'accesso alla gestione né il ruolo admin, resta sempre almeno un admin.

## Step 3 — Viste
Elenco (ricerca, filtro per ruolo, schede su telefono), scheda utente a riquadri, pagina di creazione.

## Step 4 — Test e documentazione
`tests/Feature/Admin/UserManagementTest.php`, README, `todo.md`, rinomina in `implementationPlan-V-25-gestioneUtenti.md`.
