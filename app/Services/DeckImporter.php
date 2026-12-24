<?php

namespace App\Services;

use App\Enums\DeckFormat;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DeckImporter
{
    private const MAX_BYTES = 1_048_576; // 1 MB: un mazzo pesa pochi KB

    private const NO_NAME = 'Il mazzo da importare non ha un nome: scrivilo nel campo "Nome del mazzo".';

    /**
     * Imports a deck from raw content (JSON or TXT, detected from the content itself)
     * Importa un mazzo da un contenuto grezzo (JSON o TXT, rilevato dal contenuto stesso)
     *
     * @return array{deck: ?Deck, notFound: array<int, string>, error: ?string}
     *                                                                                                 deck = il mazzo creato (null se non è stata riconosciuta nessuna carta), notFound = righe/id non risolti,
     *                                                                                                 error = motivo del fallimento (null se deck non è null)
     */
    public function fromContent(string $content, User $owner, ?string $name, DeckFormat $format, bool $isPublic = false): array
    {
        $source = $this->readContent($content);

        if ($source['error'] !== null) {
            return $this->failure($source['error'], $source['notFound']);
        }

        $name ??= $this->freeName($source['name'], $owner);
        if ($name === null) {
            return $this->failure(self::NO_NAME, $source['notFound']);
        }

        return $this->persist($source['quantities'], $source['notFound'], $source['sideboard'], $owner, $name, $format, $isPublic);
    }

    /**
     * Imports a deck from a link and remembers it, so that it can be refreshed. A link to a deck of this site
     * is read from the database (copy of that deck); anything else is downloaded
     * Importa un mazzo da un link e se lo ricorda, così si può aggiornare. Il link di un mazzo di questo sito
     * si legge dal database (copia di quel mazzo); tutto il resto si scarica
     *
     * @return array{deck: ?Deck, notFound: array<int, string>, error: ?string}
     */
    public function fromUrl(string $url, User $owner, ?string $name, DeckFormat $format, bool $isPublic = false): array
    {
        $origin = null;

        if ($this->isOwnUrl($url)) {
            $origin = $this->findOwnDeck($url);
            $source = $this->readDeck($origin, $owner);
        } else {
            $source = $this->readUrl($url);
        }

        if ($source['error'] !== null) {
            return $this->failure($source['error'], $source['notFound']);
        }

        $name ??= $this->freeName($source['name'], $owner);
        if ($name === null) {
            return $this->failure(self::NO_NAME, $source['notFound']);
        }

        return $this->persist($source['quantities'], $source['notFound'], $source['sideboard'], $owner, $name, $format, $isPublic, [
            'source_url' => $url,
            'source_deck_id' => $origin?->id,
            'source_synced_at' => now(),
        ], $origin);
    }

    /**
     * Reads the source of a deck again: if the cards differ, a new version of the deck gets the source's list
     * Rilegge la sorgente di un mazzo: se le carte sono diverse, una nuova versione prende la lista della sorgente
     *
     * @param  Deck  $deck  ultima versione di un mazzo con `source_url`
     * @param  User  $user  chi chiede l'aggiornamento (deve poter vedere la sorgente)
     * @return array{deck: ?Deck, changed: bool, notFound: array<int, string>, error: ?string}
     */
    public function refresh(Deck $deck, User $user): array
    {
        if ($deck->source_deck_id !== null) {
            $origin = Deck::find($deck->source_deck_id)?->versionChain()->latest('version')->first();
            $source = $this->readDeck($origin, $user);
        } elseif ($this->isOwnUrl($deck->source_url)) {
            $source = $this->readDeck(null, $user);
        } else {
            $source = $this->readUrl($deck->source_url);
        }

        $result = ['deck' => null, 'changed' => false, 'notFound' => $source['notFound'], 'error' => $source['error']];

        if ($source['error'] !== null) {
            return $result;
        }

        $current = $deck->cards()->get()->mapWithKeys(fn (Card $card) => [$card->id => (int) $card->pivot->quantity])->all();
        $wanted = $source['quantities'];
        $currentSide = array_map(fn (array $pivot) => $pivot['quantity'], $deck->sideboardQuantities());
        $wantedSide = $source['sideboard'];
        ksort($current);
        ksort($wanted);
        ksort($currentSide);
        ksort($wantedSide);

        if ($current === $wanted && $currentSide === $wantedSide) {
            $deck->update(['source_synced_at' => now()]);

            return ['deck' => $deck] + $result;
        }

        $next = DB::transaction(function () use ($deck, $wanted, $wantedSide) {
            $next = $deck->createNextVersion();
            $next->cards()->sync($this->pivotRows($wanted));
            $next->sideboard()->sync($this->pivotRows($wantedSide));
            $next->update(['source_synced_at' => now()]);

            return $next;
        });

        return ['deck' => $next, 'changed' => true] + $result;
    }

    /**
     * Deck name written in the JSON: `metadata.name` (official format) or `deckName` (native swudb.com)
     * Nome del mazzo scritto nel JSON: `metadata.name` (formato ufficiale) o `deckName` (nativo di swudb.com)
     *
     * @param  array<string, mixed>  $data
     */
    private function jsonName(array $data): ?string
    {
        $name = data_get($data, 'metadata.name') ?? data_get($data, 'deckName');

        return is_string($name) ? $name : null;
    }

    /**
     * Turns the source's name into a valid one, not yet used by the owner ("X", "X (2)", "X (3)"...); null if there is none
     * Rende il nome della sorgente valido e non ancora usato dal proprietario ("X", "X (2)", "X (3)"...); null se manca
     */
    private function freeName(?string $sourceName, User $owner): ?string
    {
        // gli stessi caratteri vietati da Deck::nameRules()
        $base = trim(Str::limit(trim(preg_replace('~[/\\\\?#]~', '-', $sourceName ?? '')), 240, ''));
        if ($base === '') {
            return null;
        }

        $name = $base;
        for ($n = 2; Deck::where('user_id', $owner->id)->where('name', $name)->exists(); $n++) {
            $name = "{$base} ({$n})";
        }

        return $name;
    }

    /** Whether the link points to this site / Se il link punta a questo sito */
    private function isOwnUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return $host !== '' && $host === strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));
    }

    /** Deck of this site from its page, edit or API address / Mazzo di questo sito dall'indirizzo della pagina, dell'editor o dell'API */
    private function findOwnDeck(string $url): ?Deck
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (! preg_match('~^/(?:mazzo(?:/modifica(?=/[^/]+/[^/]+/?$))?|api/decks)/([^/]+)/([^/]+)(?:/(\d+))?/?$~', $path, $m)) {
            return null;
        }

        $user = User::where('name', rawurldecode($m[1]))->first();

        return $user === null ? null : Deck::where('user_id', $user->id)
            ->where('name', rawurldecode($m[2]))
            ->when(isset($m[3]), fn ($q) => $q->where('version', (int) $m[3]))
            ->latest('version')
            ->first();
    }

    /**
     * @return array{quantities: array<string, int>, notFound: array<int, string>, sideboard: array<string, int>, error: ?string, name: ?string}
     */
    private function readDeck(?Deck $deck, User $viewer): array
    {
        // stesso messaggio per "non esiste" e "privato": non si rivela l'esistenza dei mazzi altrui
        if ($deck === null || ! Gate::forUser($viewer)->allows('view', $deck)) {
            return $this->source([], error: 'Mazzo di origine non trovato o non visibile.');
        }

        $quantities = $deck->cards()->get()->mapWithKeys(fn (Card $card) => [$card->id => (int) $card->pivot->quantity])->all();

        $sideboard = array_map(fn (array $pivot) => $pivot['quantity'], $deck->sideboardQuantities());

        return $this->source($quantities, sideboard: $sideboard, error: $quantities === [] && $sideboard === [] ? 'Il mazzo di origine è vuoto.' : null, name: $deck->name);
    }

    /**
     * @return array{quantities: array<string, int>, notFound: array<int, string>, sideboard: array<string, int>, error: ?string, name: ?string}
     */
    private function readUrl(string $url): array
    {
        [$body, $error] = $this->download($url);

        return $body === null ? $this->source([], error: $error) : $this->readContent($body);
    }

    /**
     * @return array{quantities: array<string, int>, notFound: array<int, string>, sideboard: array<string, int>, error: ?string, name: ?string}
     */
    private function readContent(string $content): array
    {
        $data = json_decode($content, true);

        [$rows, $sideboard] = is_array($data) ? $this->parseJson($data) : $this->parseText($content);

        $quantities = ['main' => [], 'side' => []];
        $notFound = [];

        foreach (['main' => $rows, 'side' => $sideboard] as $part => $partRows) {
            foreach ($partRows as $row) {
                if ($row['card'] === null) {
                    $notFound[] = $row['label'];
                } elseif ($row['count'] > 0) {
                    // Se il file conteneva l'id di una variante/promo, si riconduce sempre all'originale
                    $cardId = $row['card']->original_card_id ?? $row['card']->id;
                    $quantities[$part][$cardId] = ($quantities[$part][$cardId] ?? 0) + $row['count'];
                }
            }
        }

        $empty = $quantities['main'] === [] && $quantities['side'] === [];

        return $this->source($quantities['main'], $notFound, $quantities['side'], $empty ? 'Nessuna carta riconosciuta nel file.' : null, is_array($data) ? $this->jsonName($data) : null);
    }

    /**
     * @param  array<string, int>  $quantities
     * @param  array<int, string>  $notFound
     * @return array{quantities: array<string, int>, notFound: array<int, string>, sideboard: array<string, int>, error: ?string, name: ?string}
     */
    private function source(array $quantities, array $notFound = [], array $sideboard = [], ?string $error = null, ?string $name = null): array
    {
        return compact('quantities', 'notFound', 'sideboard', 'error', 'name');
    }

    /**
     * Whether the host resolves to a public address (no private/reserved ranges): the URL is typed by the user,
     * so the server must not be usable to reach internal services (SSRF). Protected so tests can bypass the DNS lookup.
     * Se l'host risolve a un indirizzo pubblico (niente range privati/riservati): l'URL lo scrive l'utente, quindi il server
     * non deve poter raggiungere servizi interni (SSRF). Protected così i test possono saltare la risoluzione DNS.
     */
    protected function isPublicHost(string $host): bool
    {
        $ip = gethostbyname($host); // se non risolve restituisce l'host invariato, che non è un IP valido

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * @return array{0: ?string, 1: ?string} [body, error]: uno dei due è sempre null
     */
    private function download(string $url): array
    {
        if (preg_match('~^https?://(?:www\.)?swudb\.com/deck/([A-Za-z0-9]+)~', $url, $m)) {
            $url = "https://swudb.com/api/deck/{$m[1]}";
        }

        $parts = parse_url($url);
        if (($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])) {
            return [null, 'Sono accettati solo URL https.'];
        }
        if (! $this->isPublicHost($parts['host'])) {
            return [null, 'Indirizzo non consentito o host non raggiungibile.'];
        }

        try {
            // Nessun redirect: il controllo sull'host varrebbe solo per il primo indirizzo, non per quelli a cui rimanda
            $response = Http::timeout(10)->connectTimeout(5)->withoutRedirecting()
                ->accept('application/json, text/plain')
                ->get($url);
        } catch (ConnectionException) {
            return [null, 'URL non raggiungibile.'];
        }

        if ($response->redirect()) {
            return [null, "L'URL rimanda a un altro indirizzo: incolla direttamente l'indirizzo finale."];
        }
        if ($response->failed()) {
            return [null, "L'URL ha risposto con errore HTTP {$response->status()}."];
        }

        $contentType = strtolower((string) $response->header('Content-Type'));
        if (! str_contains($contentType, 'json') && ! str_contains($contentType, 'text/plain')) {
            return [null, 'L\'URL non restituisce un file di mazzo (atteso JSON o testo, ricevuto "'.($contentType ?: 'sconosciuto').'").'];
        }

        $body = $response->body();
        if (strlen($body) > self::MAX_BYTES) {
            return [null, 'Il file è troppo grande.'];
        }

        return [$body, null];
    }

    /**
     * @param  array<string, mixed>  $data  JSON decodificato (ufficiale o nativo di swudb.com)
     * @return array{0: list<array{label: string, card: ?Card, count: int}>, 1: list<array{label: string, card: ?Card, count: int}>} [righe del mazzo, righe della sideboard]
     */
    private function parseJson(array $data): array
    {
        if (isset($data['shuffledDeck'])) {
            $data = $this->convertSwudb($data);
        }

        $entries = [];
        foreach (['leader', 'secondleader', 'base'] as $key) {
            if (isset($data[$key]['id'])) {
                $entries[] = $data[$key];
            }
        }
        foreach ((array) ($data['deck'] ?? []) as $entry) {
            $entries[] = $entry;
        }

        $toRow = function (mixed $entry): array {
            $id = (string) ($entry['id'] ?? '');

            return ['label' => $id, 'card' => $this->findById($id), 'count' => (int) ($entry['count'] ?? 1)];
        };

        return [array_map($toRow, $entries), array_map($toRow, array_values((array) ($data['sideboard'] ?? [])))];
    }

    /**
     * @return array{0: list<array{label: string, card: ?Card, count: int}>, 1: list<array{label: string, card: ?Card, count: int}>} [righe del mazzo, righe della sideboard]
     */
    private function parseText(string $text): array
    {
        $rows = [];
        $sideboard = [];
        $section = null;

        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (in_array($line, ['Leaders', 'Base', 'Deck', 'Sideboard'], true)) {
                $section = $line;

                continue;
            }

            // Riga fuori da una sezione o che non ha la forma "{copie} | {nome}[ | {titolo}]": non si perde in silenzio
            if ($section === null || ! preg_match('/^(\d+)\s*\|\s*([^|]+?)\s*(?:\|\s*(.+))?$/', $line, $m)) {
                $rows[] = ['label' => $line, 'card' => null, 'count' => 1];

                continue;
            }

            $row = ['label' => $line, 'card' => $this->findByText(trim($m[2]), trim($m[3] ?? '')), 'count' => (int) $m[1]];
            if ($section === 'Sideboard') {
                $sideboard[] = $row;
            } else {
                $rows[] = $row;
            }
        }

        return [$rows, $sideboard];
    }

    /**
     * Converts the native swudb.com JSON into the official format
     * Converte il JSON nativo di swudb.com nel formato ufficiale
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function convertSwudb(array $data): array
    {
        $id = fn (array $card): string => data_get($card, 'defaultExpansionAbbreviation', '').'_'.data_get($card, 'defaultCardNumber', '');

        $official = ['deck' => [], 'sideboard' => []];

        foreach (['leader' => 'leader', 'secondLeader' => 'secondleader', 'base' => 'base'] as $from => $to) { // 'secondLeader': da verificare (7.7.0)
            if (isset($data[$from]) && is_array($data[$from])) {
                $official[$to] = ['id' => $id($data[$from]), 'count' => 1];
            }
        }

        foreach ((array) $data['shuffledDeck'] as $entry) {
            $card = (array) ($entry['card'] ?? []);
            if (($entry['count'] ?? 0) > 0) {
                $official['deck'][] = ['id' => $id($card), 'count' => (int) $entry['count']];
            }
            if (($entry['sideboardCount'] ?? 0) > 0) {
                $official['sideboard'][] = ['id' => $id($card), 'count' => (int) $entry['sideboardCount']];
            }
        }

        return $official;
    }

    /**
     * Card from an official id "{EXPANSION}_{number}" (SOR_134, SOR_005 and SOR_5 are the same card)
     * Carta da un id ufficiale "{ESPANSIONE}_{numero}" (SOR_134; SOR_005 e SOR_5 sono la stessa carta)
     */
    private function findById(string $id): ?Card
    {
        if (! preg_match('/^([A-Za-z0-9]+)_(\d+)$/', $id, $m)) {
            return null;
        }

        $exp = strtoupper($m[1]);
        $num = (int) $m[2];

        // Prima cerca tra gli originali; se è un codice promo (es. SOROP_1 o JTLP_1), trova la variante
        return Card::originals()->where('expansion', $exp)->where('number', $num)->first()
            ?? Card::where('expansion', $exp)->where('number', $num)->first();
    }

    /**
     * Card from a TXT line: by name and title, or by "EXP-number" for the exports of the old SWUDB
     * Carta da una riga TXT: per nome e titolo, oppure per "ESP-numero" negli export della vecchia SWUDB
     */
    private function findByText(string $name, string $title): ?Card
    {
        if (preg_match('/^([A-Za-z0-9]+)-(\d+)$/', $name, $m)) {
            $exp = strtoupper($m[1]);
            $num = (int) $m[2];

            return Card::originals()->where('expansion', $exp)->where('number', $num)->first()
                ?? Card::where('expansion', $exp)->where('number', $num)->first();
        }

        return Card::originals()
            ->where('name', $name)
            ->when(
                $title !== '',
                fn ($q) => $q->where('title', $title),
                fn ($q) => $q->where(fn ($q) => $q->whereNull('title')->orWhere('title', ''))
            )
            ->orderByDesc('release_date') // più ristampe con lo stesso nome: la più recente
            ->first();
    }

    /**
     * @param  array<string, int>  $quantities
     * @param  array<int, string>  $notFound
     * @param  array<string, mixed>  $link  colonne `source_*` (vuoto per l'import da file)
     * @return array{deck: ?Deck, notFound: array<int, string>, error: ?string}
     */
    private function persist(array $quantities, array $notFound, array $sideboard, User $owner, string $name, DeckFormat $format, bool $isPublic, array $link = [], ?Deck $origin = null): array
    {
        $deck = DB::transaction(function () use ($quantities, $sideboard, $owner, $name, $format, $isPublic, $link, $origin) {
            $deck = Deck::create($link + [
                'user_id' => $owner->id,
                'name' => $name,
                'format' => $format,
                'is_public' => $isPublic,
                'version' => 1,
            ]);
            $deck->cards()->attach($this->pivotRows($quantities));
            $deck->sideboard()->attach($this->pivotRows($sideboard));

            if ($origin !== null) {
                $deck->tags()->sync($origin->tags()->pluck('tags.id'));
            }

            return $deck;
        });

        return ['deck' => $deck, 'notFound' => $notFound, 'error' => null];
    }

    /**
     * @param  array<int, string>  $notFound
     * @return array{deck: null, notFound: array<int, string>, error: ?string}
     */
    private function failure(?string $error, array $notFound = []): array
    {
        return ['deck' => null, 'notFound' => $notFound, 'error' => $error];
    }

    /**
     * @param  array<string, int>  $quantities
     * @return array<string, array{quantity: int}> righe per attach()/sync()
     */
    private function pivotRows(array $quantities): array
    {
        return array_map(fn (int $quantity) => ['quantity' => $quantity], $quantities);
    }
}
