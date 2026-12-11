# Piano 19 — Test nella pipeline (CI/CD)

## Obiettivo
Far girare la suite Pest nella GitHub Action prima della build dell'immagine. Se un test fallisce, `build` e `deploy` non partono: su ghcr.io il tag `:new` resta quello vecchio, la VM non esegue `deploy-image.sh` (quindi niente `git pull`, niente `docker pull`, niente migrazioni) e il sito continua a girare sulla versione precedente.

## Stato di partenza
- `.github/workflows/deploy-unlimiteddb.yml` ha due job: `build` (immagine su ghcr.io) e `deploy` (SSH sulla VM, `needs: build`), scatenati da un push su `new`.
- I test si lanciano solo a mano da host (`composer test`): l'immagine Docker usa `composer install --no-dev`, quindi Pest non c'è nell'immagine e **i test non possono girare nel `Dockerfile`**. Girano sul runner di GitHub, che ha il checkout completo.
- `phpunit.xml` forza SQLite in memoria, cache/sessioni `array`, coda `sync`, mail `array`: nessun servizio esterno (MariaDB, Redis) da avviare.
- Le viste includono `@vite(...)`: senza `public/build/manifest.json` ogni test che rende una pagina fallisce. Sul runner `public/build` non esiste, quindi serve `npm ci && npm run build` (come lo stage `node-builder` del `Dockerfile`).
- Gli stage del `Dockerfile` usano PHP 8.2 e Node 20: il runner usa le stesse versioni, così i test girano sull'ambiente di produzione.

## Decisioni
1. Nuovo job `test` nello stesso workflow; `build` ha `needs: test`, `deploy` ha già `needs: build`. Un solo file, un solo `concurrency`.
2. Trigger invariato (push su `new`). Non si aggiunge `pull_request`: oggi si lavora direttamente su `new` e il `concurrency` serializzerebbe anche le PR con i deploy. Si può aggiungere in seguito.
3. I test non mandano nulla all'esterno (Telegram con `Http::fake`, la prova dal vivo è saltata di default senza `TELEGRAM_LIVE_TEST`), quindi nel job non servono segreti.
4. `LOG_CHANNEL=null` come in `test.cmd`, per non riempire `storage/logs` sul runner.
5. Limite noto: la pipeline blocca i deploy con test rossi, non intercetta guasti a runtime sulla VM (per quelli resta il rollback con il tag `sha-<commit>` descritto nel README).
6. Un push con test rossi arriva comunque sul branch `new` su GitHub (il blocco è sul deploy, non sul push): la VM non fa `git pull` finché un push successivo non torna verde, perché `git pull` sta dentro `deploy-image.sh`.

## Step

### Step 1 — Job `test` nel workflow
Aggiungere a `.github/workflows/deploy-unlimiteddb.yml`, prima di `build`:

- `actions/checkout@v4`
- `shivammathur/setup-php@v2`: PHP `8.2`, estensioni `mbstring, bcmath, xml, gd, zip, pdo_sqlite, sqlite3`, `coverage: none`
- `actions/setup-node@v4`: Node 20 con `cache: npm`
- `ramsey/composer-install@v3` (installa le dipendenze con cache, incluso `--dev`, perché serve Pest)
- `cp .env.example .env` e `php artisan key:generate` (senza `APP_KEY` le pagine con sessione e cookie non rispondono)
- `npm ci` e `npm run build`
- `composer test` (esegue `config:clear` e `php artisan test`) con `LOG_CHANNEL=null`

### Step 2 — Collegare `build` al test
`build:` prende `needs: test`. `deploy:` resta `needs: build`.

### Step 3 — Verifica
1. Push con la suite verde: i tre job partono in ordine (`test` → `build` → `deploy`).
2. Push di prova con un test rotto di proposito (poi annullato): `test` fallisce, `build` e `deploy` risultano "skipped", `docker manifest inspect ghcr.io/rickymandich/swudb:new` restituisce ancora il digest di prima e il sito risponde con la versione di prima.
3. Tempi del job `test` annotati nel README (l'ordine di grandezza serve a decidere se in futuro vale la pena aggiungere altro).

### Step 4 — Documentazione
- README, sezione "Deploy": il workflow ha tre job e perché i test sono sul runner e non nel `Dockerfile`.
- README, sezione "Test": i test girano anche a ogni push su `new`.
- `todo.md`: sezione di questo piano.
- Rinominare questo file in `implementationPlan-V-19-ciTestNellaPipeline.md`.

## Fuori piano (da decidere)
- Notifica Telegram all'admin quando `test` fallisce (`NotifyAdminJob` esiste ma gira nell'app, non nella Action: servirebbe una chiamata `curl` con il token come secret GitHub).
- Trigger su `pull_request`.
- Cache di Composer/npm già coperta dalle action usate; la cache di Docker (`type=gha`) resta com'è.
