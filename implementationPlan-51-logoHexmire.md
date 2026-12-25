# Piano 51: logo Hexmire in tutto il sito

## In breve
Il logo del sito diventa la cornice Hexmire con dentro il simbolo di UnlimitedDB. Le icone (già fatte, infrastruttura) si generano nella build; manca solo mostrare lo stesso logo dentro le pagine.

## Step 1: già fatto (infrastruttura)
- `Dockerfile` (stage `icon-builder`), `docker/icons/compose-logo.py`, `docker/icons/main-logo.svg` (riserva), `docker/icons/generate-icons.sh`, workflow di deploy (`LOGO_CACHEBUST`), README.

## Step 2: logo nelle pagine (da applicare a mano)
In `resources/views/components/application-logo.blade.php` sostituire `asset('icon-mine.svg')` con `asset('build/icons/logo.svg')`:

```blade
<img src="{{ asset('build/icons/logo.svg') }}" {{ $attributes }} alt="Application Logo">
```

Lo usano sia la barra in alto (`layouts/navigation.blade.php`) sia la pagina di login (`layouts/guest.blade.php`). Se nella barra la scritta risulta troppo piccola, aumentare lì la classe di altezza del componente.

## Step 3: verifica
1. `docker compose -f docker-compose.dev.yml up -d --build`
2. Controllare che esista `public/build/icons/logo.svg` e che nel log compaia "Cornice scaricata" (o l'avviso della copia di riserva, finché mandich.dev non è online).
3. Aprire `/carte` e `/login`, in tema chiaro e scuro.

A verifica fatta rinominare in `implementationPlan-V-51-logoHexmire.md`.
