# 19 — Test nella pipeline

Piano: [`implementationPlan-V-19-ciTestNellaPipeline.md`](../implementationPlan-V-19-ciTestNellaPipeline.md)

[← Torna al todo generale](../todo.md)

## 19 — Test nella pipeline ✅ `implementationPlan-V-19-ciTestNellaPipeline.md` (completato; verifica su GitHub confermata il 2026-12-14)
- [x] Step 1 Job `test` in `.github/workflows/deploy-unlimiteddb.yml` (PHP 8.2, Node 20, `.env` da `.env.example` con `key:generate`, `npm ci && npm run build` per il manifest di Vite, `composer test` con `LOG_CHANNEL=null`; nessun segreto)
- [x] Step 2 `build` con `needs: test` (`deploy` resta `needs: build`)
- [x] Step 3 Verifica su GitHub (dopo il prossimo push su `new`): suite verde → `test`, `build`, `deploy` in ordine; poi un push di prova con un test rotto di proposito (poi annullato): `build` e `deploy` "skipped", `docker manifest inspect ghcr.io/rickymandich/swudb:new` con lo stesso digest di prima. Annotare nel README i tempi del job `test`
- [x] Step 4 README (sezioni "Deploy" con i tre job e il perché dei test sul runner, e "Test")
- [x] Rinominare in `implementationPlan-V-19-ciTestNellaPipeline.md` dopo lo Step 3
