# Piano 28 — Ricerca

## Analisi (in parole semplici)

Il filtro delle carte cerca solo nel **nome**. Mancano sottotitolo, testo della carta, rarità e arena. La lista dei
mazzi pubblici non ha nessuna ricerca. Il filtro è un componente solo (`<x-cards-filter>`), usato da `/carte`,
`/collezione` e dall'editor dei mazzi: aggiungendo i campi lì compaiono in tutti e tre. Lo usano anche
`/api/cards/search` e la ricerca dell'editor (tramite `CardSearch::FILTER_KEYS`).

Limite noto: il testo delle carte nel database contiene codice HTML, quindi cercare parole come "strong" o "br"
trova carte a caso. Non si risolve senza cambiare il database: lo scrivo nel README.

Questo piano crea anche due scorciatoie sui mazzi (`latestVersions`, `visibleTo`) che i piani 29 e 31 riusano:
**va eseguito prima di quelli**.

## Passi

### 1. `CardSearch` (`app/Services/CardSearch.php`)
- `FILTER_KEYS`: aggiungere `testo`, `rarita`, `arene`.
- `apply()`:
  - `nome` cerca in `name` **oppure** `title` (`where(fn ($q) => $q->where('name', 'like', ...)->orWhere('title', 'like', ...))`);
  - `testo`: `text` o `deploy_text` contengono la stringa;
  - `rarita`: `whereIn('rarity', (array) ...)`;
  - `arene`: `whereIn('arena', (array) ...)`.
- `filterOptions()`: aggiungere `rarities` (elenco fisso: Comune, Non Comune, Rara, Leggendaria, Speciale) e
  `arenas` (`Card::originals()->whereNotNull('arena')->distinct()->orderBy('arena')->pluck('arena')`).

### 2. Componente `components/cards-filter.blade.php`
- Nuovi `@props`: `rarities` e `arenas` (default `[]`).
- Aggiungere `testo`, `rarita`, `arene` all'elenco di `$hasFilters` (il pannello si apre se un filtro è attivo).
- Campo "Testo della carta" accanto a "Nome", due gruppi di badge "Rarità" e "Arena" nello stile di "Tipo".
- Le viste `cards/index`, `collection/index` e `decks/edit` passano `:rarities="$rarities" :arenas="$arenas"`
  (le variabili arrivano già da `filterOptions()`).

### 3. Ricerca dell'editor mazzi e API
- `DeckController::searchCards`: validare `testo` (stringa, max 100), `rarita.*` (tra le rarità), `arene.*` (stringa).
- Controllare `Api\CardController::search`: se valida i parametri a mano, aggiungere i tre nuovi.

### 4. Scorciatoie sui mazzi (`app/Models/Deck.php`)
- `scopeLatestVersions($q)`: `whereDoesntHave('nextVersion')`.
- `scopeVisibleTo($q, ?User $user)`: pubblici, più i propri se loggato (stessa regola di oggi in `DeckController::index`).

### 5. Lista dei mazzi
- `DeckController::index` usa le due scorciatoie e accetta: `cerca` (nome del mazzo), `leader` (nome o titolo di
  un leader, `whereHas('leaders', ...)`), `formato` (`Rule::enum(DeckFormat::class)`), `miei=1` (solo loggati).
- `paginate(20)->withQueryString()`.
- `decks/index.blade.php`: modulo GET sopra l'elenco con i quattro campi, pulsante "Cerca" e "Azzera";
  il messaggio per elenco vuoto diventa "Nessun mazzo corrisponde ai filtri" quando ce n'è uno attivo.
- Formato mostrato come "Premier / Eternal / Twin Suns" (`DeckFormat::label()`, creato nel piano 27).

### 6. Test
- `tests/Feature/Services/CardSearchTest.php`: nome trova anche il sottotitolo; testo; rarità multipla; arena; combinazione con i filtri esistenti.
- Nuovo `tests/Feature/Decks/DeckListFilterTest.php`: nome, leader, formato, `miei`; i mazzi privati di altri non compaiono mai, nemmeno cercandoli per nome; solo l'ultima versione.
- `DeckPagesTest`: la ricerca dell'editor accetta i nuovi filtri.

### 7. Chiusura
Suite completa, README (filtri nuovi, limite sull'HTML, filtri della lista mazzi, parametri dell'API), `todo.md`,
rinomina in `implementationPlan-V-28-ricerca.md`.

## Da provare a mano
Filtro con testo + rarità + arena su `/carte`; stessi campi nell'editor mazzi e in `/collezione`; filtri sulla lista mazzi da telefono.
