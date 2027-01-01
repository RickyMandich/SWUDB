# Piano 54 — Prezzi Cardmarket

[Piano](../implementationPlan-V-54-prezziCardmarket.md)

- [x] Tabelle e modelli
- [x] Importazione quotidiana e abbinamento
- [x] Pagina admin di correzione
- [x] Prezzi nelle viste e pagina del valore della collezione
- [x] Test e documentazione

## Correzioni

- [x] 2027-01-01: la prima importazione in produzione finiva la memoria leggendo i nomi inglesi; ora la lettura libera la memoria a ogni pagina ed è riprendibile

## Da fare dopo il deploy

- [ ] Lanciare la prima importazione (`/admin/prezzi`, "Aggiorna adesso") e controllare che la VM riesca a scaricare i file
- [ ] Controllare che il link "vedi su Cardmarket" apra il prodotto giusto
- [ ] Controllare a campione gli abbinamenti "dedotti", partendo dalle carte più costose
- [ ] Verificare i termini d'uso di Cardmarket per mostrare i prezzi nel sito
