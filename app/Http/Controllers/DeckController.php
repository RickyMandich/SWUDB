<?php

namespace App\Http\Controllers;

use App\Enums\CardOrder;
use App\Enums\DeckFormat;
use App\Models\Card;
use App\Models\CardLoan;
use App\Models\Deck;
use App\Models\Tag;
use App\Models\User;
use App\Services\Cardmarket\PriceBook;
use App\Services\CardSearch;
use App\Services\CardThumbnails;
use App\Services\DeckComparer;
use App\Services\DeckExporter;
use App\Services\DeckGapCalculator;
use App\Services\DeckImporter;
use App\Services\DeckValidation\DeckFormatValidatorFactory;
use App\Services\DrawProbability;
use App\Services\ProxySheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeckController extends Controller
{
    /**
     * Risolve il mazzo dall'utente e dal nome mazzo: l'ultima versione, oppure quella indicata da $version
     */
    protected function resolveDeck(string $username, string $deckname, ?int $version = null): Deck
    {
        $user = User::where('name', $username)->firstOrFail();

        return Deck::where('user_id', $user->id)
            ->where('name', $deckname)
            ->when($version !== null, fn ($q) => $q->where('version', $version))
            ->latest('version')
            ->firstOrFail();
    }

    /**
     * Elenca i mazzi pubblici più quelli dell'utente loggato
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $validated = $request->validate([
            'cerca' => ['nullable', 'string', 'max:100'],
            'leader' => ['nullable', 'string', 'max:100'],
            'formato' => ['nullable', Rule::enum(DeckFormat::class)],
            'miei' => ['nullable', 'boolean'],
            'tag' => ['nullable', 'integer'],
        ]);

        $decks = Deck::with('leaders', 'baseCard', 'user', 'tags') // eager load: anteprima nella lista senza N+1
            ->latestVersions() // solo l'ultima versione di ogni catena
            ->visibleTo($user)
            ->when($validated['cerca'] ?? null, fn ($q, $nome) => $q->where('name', 'like', "%{$nome}%"))
            ->when($validated['leader'] ?? null, fn ($q, $leader) => $q->whereHas('leaders', fn ($l) => $l->where(
                fn ($l2) => $l2->where('cards.name', 'like', "%{$leader}%")->orWhere('cards.title', 'like', "%{$leader}%")
            )))
            ->when($validated['formato'] ?? null, fn ($q, $formato) => $q->where('format', $formato))
            ->when($user && $request->boolean('miei'), fn ($q) => $q->where('user_id', $user->id))
            ->when($validated['tag'] ?? null, fn ($q, $tag) => $q->whereHas('tags', fn ($t) => $t->where('tags.id', $tag)))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('decks.index', [
            'decks' => $decks,
            'filters' => $validated,
            'tags' => Tag::filterOptions($user)->get(),
            'hasFilters' => collect($validated)->contains(fn ($v) => filled($v) && $v !== '0' && $v !== false),
        ]);
    }

    public function create(): View
    {
        return view('decks.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => Deck::nameRules($request->user()->id),
            'format' => ['required', Rule::enum(DeckFormat::class)],
            'is_public' => ['boolean'],
        ]);

        $deck = Deck::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'format' => $validated['format'],
            'is_public' => $request->boolean('is_public'),
            'version' => 1,
        ]);

        return redirect()->route('decks.edit', [
            'username' => $request->user()->name,
            'deckname' => $deck->name,
        ]);
    }

    /**
     * Changes name, visibility (all versions) and format (latest version only) of a deck
     * Cambia nome e visibilità (tutte le versioni) e formato (solo l'ultima) di un mazzo
     */
    public function update(Request $request, string $username, string $deckname): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $validated = $request->validateWithBag('settings', [
            'name' => Deck::nameRules($deck->user_id, $deck->name),
            'format' => ['required', Rule::enum(DeckFormat::class)],
            'is_public' => ['required', 'boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer'],
            'new_tags' => ['nullable', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($deck, $validated, $request) {
            $deck->update(['format' => $validated['format']]);
            $deck->versionChain()->update(['name' => $validated['name'], 'is_public' => $request->boolean('is_public')]);

            // i tag valgono per tutte le versioni
            $tagIds = Tag::idsFromInput($deck, $validated['tags'] ?? [], $validated['new_tags'] ?? null);
            foreach ($deck->versionChain()->get() as $version) {
                $version->tags()->sync($tagIds);
            }
            Tag::pruneUnused();
        });

        return redirect()->route('decks.edit', [$username, $validated['name']])
            ->with('status', 'Impostazioni del mazzo salvate.');
    }

    /**
     * Deletes a deck with all its versions (cards and loans recorded on them go with it)
     * Elimina un mazzo con tutte le sue versioni (cadono anche carte e prestiti segnati su di esse)
     */
    public function destroy(string $username, string $deckname): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('delete', $deck);

        $deck->versionChain()->delete();
        Tag::pruneUnused();

        return redirect()->route('decks.index')->with('status', "Mazzo \"{$deck->name}\" eliminato.");
    }

    /**
     * Calcola i dati statistici di un mazzo (totale, curva costi per tipo, grafici avanzati, tratti, medie)
     */
    protected function getDeckStatisticsData(Deck $deck): array
    {
        // Solo il mazzo vero e proprio: leader e base hanno un ruolo a parte e la base non ha costo
        $main = $deck->cards->reject(fn (Card $card) => in_array($card->type, ['Leader', 'Base']));
        $qty = fn (Card $card): int => (int) $card->pivot->quantity;
        $total = $main->sum($qty);

        // Curva dei costi senza buchi: ogni costo da 0 al massimo
        $curve = $main->groupBy(fn (Card $card) => (int) $card->cost)->map(fn ($cards) => $cards->sum($qty));
        $maxCost = $curve->keys()->max();
        $allCosts = $maxCost !== null ? range(0, (int) $maxCost) : [0];
        $costCurve = collect($allCosts)->mapWithKeys(fn (int $cost) => [$cost => $curve[$cost] ?? 0]);

        // Curve dei costi suddivise per tipo di carta per i toggle interattivi
        $curveForType = function (string $type) use ($main, $allCosts, $qty) {
            $cardsOfType = $main->where('type', $type);
            $typeCurve = $cardsOfType->groupBy(fn (Card $c) => (int) $c->cost)->map(fn ($cards) => $cards->sum($qty));

            return collect($allCosts)->mapWithKeys(fn (int $cost) => [$cost => $typeCurve[$cost] ?? 0])->values()->all();
        };

        $costCurveByType = [
            'Unità' => $curveForType('Unità'),
            'Miglioria' => $curveForType('Miglioria'),
            'Evento' => $curveForType('Evento'),
        ];

        $byType = $main->groupBy('type')->map(fn ($cards) => $cards->sum($qty));

        // Tratti pesati per copie: 3 copie di un'unità con un tratto contano 3.
        // Si chiama $deckTraits (non $traits) per non collidere con le opzioni del filtro carte, che nella vista edit usano $traits
        $deckTraits = $main
            ->flatMap(fn (Card $card) => $card->traits->map(fn ($trait) => ['name' => $trait->name, 'qty' => $qty($card)]))
            ->groupBy('name')
            ->map(fn ($rows) => $rows->sum('qty'))
            ->sortDesc();

        // Medie potenza e vita delle unità complessive (per retrocompatibilità test)
        $units = $main->where('type', 'Unità');
        $unitCount = $units->sum($qty);
        $avgPower = $unitCount ? $units->sum(fn (Card $card) => (int) $card->power * $qty($card)) / $unitCount : null;
        $avgHealth = $unitCount ? $units->sum(fn (Card $card) => (int) $card->health * $qty($card)) / $unitCount : null;

        // Potenza e vita medie per costo delle unità (grafico a diffusione / linee)
        $unitsByCost = $units->groupBy(fn (Card $c) => (int) $c->cost)->sortKeys();
        $powerHealthByCost = [];
        foreach ($unitsByCost as $cost => $cards) {
            $cCount = $cards->sum($qty);
            if ($cCount > 0) {
                $powerHealthByCost[] = [
                    'cost' => (int) $cost,
                    'power' => round($cards->sum(fn (Card $c) => (int) $c->power * $qty($c)) / $cCount, 2),
                    'health' => round($cards->sum(fn (Card $c) => (int) $c->health * $qty($c)) / $cCount, 2),
                ];
            }
        }

        // Grafico a torta degli aspetti (con fette zebrate per carte multi-aspetto)
        $aspectGroups = [];
        foreach ($main as $card) {
            $aspects = $card->aspects->sortBy('pivot.position');
            if ($aspects->isEmpty()) {
                $key = 'Neutrale';
                $colors = ['#9ca3af'];
            } else {
                $key = $aspects->pluck('name')->join(' / ');
                $colors = $aspects->map(fn ($a) => $a->color ?: '#9ca3af')->values()->all();
            }

            if (! isset($aspectGroups[$key])) {
                $aspectGroups[$key] = [
                    'label' => $key,
                    'count' => 0,
                    'colors' => $colors,
                ];
            }
            $aspectGroups[$key]['count'] += $qty($card);
        }
        $aspectStats = array_values($aspectGroups);

        // Grafico a torta delle rarità:
        // Colori specificati: leggendaria#00c8f3, rara#f1c000, non comune#d1d1d1, comune#964d02, speciale#000000
        $rarityColorMap = [
            'leggendaria' => '#00c8f3',
            'rara' => '#f1c000',
            'non comune' => '#d1d1d1',
            'comune' => '#964d02',
            'speciale' => '#000000',
        ];

        $rarityGroups = [];
        foreach ($main as $card) {
            $rawRarity = trim((string) ($card->rarity ?: 'Comune'));
            $normRarity = strtolower($rawRarity);
            $color = $rarityColorMap[$normRarity] ?? '#9ca3af';

            if (! isset($rarityGroups[$rawRarity])) {
                $rarityGroups[$rawRarity] = [
                    'label' => $rawRarity,
                    'count' => 0,
                    'color' => $color,
                ];
            }
            $rarityGroups[$rawRarity]['count'] += $qty($card);
        }

        $rarityOrder = ['Speciale' => 1, 'Comune' => 2, 'Non comune' => 3, 'Rara' => 4, 'Leggendaria' => 5];
        uksort($rarityGroups, fn ($a, $b) => ($rarityOrder[$a] ?? 99) <=> ($rarityOrder[$b] ?? 99));
        $rarityStats = array_values($rarityGroups);

        return compact(
            'total',
            'costCurve',
            'costCurveByType',
            'byType',
            'deckTraits',
            'avgPower',
            'avgHealth',
            'powerHealthByCost',
            'aspectStats',
            'rarityStats'
        );
    }

    /**
     * Visualizzazione in sola lettura (accessibile se mazzo pubblico o se proprietario)
     */
    public function show(string $username, string $deckname, ?int $version = null): View
    {
        $deck = $this->resolveDeck($username, $deckname, $version);
        Gate::authorize('view', $deck);

        $deck->load(['cards.aspects', 'cards.traits', 'sideboard', 'leaders', 'baseCard', 'user', 'tags']);
        $validationErrors = DeckFormatValidatorFactory::make($deck->format)->validate($deck);
        $isLatest = ! $deck->nextVersion()->exists();
        $stats = $this->getDeckStatisticsData($deck);
        $order = CardOrder::fromRequest(request());
        $order->applyToDeck($deck);

        // prezzi (piano 54): versione meno cara di ogni carta, sideboard compresa
        $quantities = [];
        foreach ($deck->cards->concat($deck->sideboard) as $card) {
            $quantities[$card->id] = ($quantities[$card->id] ?? 0) + (int) $card->pivot->quantity;
        }
        $prices = (new PriceBook)->cheapest(array_keys($quantities));
        $deckCost = PriceBook::total($quantities, $prices);

        return view('decks.show', compact('deck', 'validationErrors', 'isLatest', 'order', 'prices', 'deckCost') + $stats);
    }

    /**
     * Side by side comparison of two decks or of two versions of the same deck, chosen by id (?a=12&b=15)
     * Confronto affiancato tra due mazzi o tra due versioni dello stesso mazzo, scelti per id (?a=12&b=15)
     */
    public function compare(Request $request, DeckComparer $comparer): View
    {
        $validated = $request->validate([
            'a' => ['nullable', 'integer', 'min:1'],
            'b' => ['nullable', 'integer', 'min:1'],
        ]);

        // id inesistente → 404, mazzo privato altrui → 403
        $find = function (?int $id) {
            if ($id === null) {
                return null;
            }
            $deck = Deck::findOrFail($id);
            Gate::authorize('view', $deck);

            return $deck;
        };
        $a = $find(isset($validated['a']) ? (int) $validated['a'] : null);
        $b = $find(isset($validated['b']) ? (int) $validated['b'] : null);

        // tutte le versioni dei mazzi che chi guarda può vedere, per i due menu a tendina
        $options = Deck::visibleTo($request->user())->with('user')->get()
            ->sortBy([['user.name', 'asc'], ['name', 'asc'], ['version', 'asc']])
            ->values();

        return view('decks.compare', [
            'a' => $a,
            'b' => $b,
            'options' => $options,
            'comparison' => $a && $b ? $comparer->compare($a, $b, $order = CardOrder::fromRequest($request)) : null,
            'order' => $order ?? CardOrder::fromRequest($request),
        ]);
    }

    /**
     * Draw probabilities of the deck (leader and base excluded): per card, and a summary of the opening hand
     * Probabilità di pescata del mazzo (leader e base esclusi): per carta, e un riepilogo della mano iniziale
     */
    public function draws(Request $request, DrawProbability $probability, string $username, string $deckname, ?int $version = null): View
    {
        $deck = $this->resolveDeck($username, $deckname, $version);
        Gate::authorize('view', $deck);

        $validated = $request->validate([
            'mano' => ['nullable', 'integer', 'min:1', 'max:10'],
            'pesca' => ['nullable', 'integer', 'min:0', 'max:5'],
        ]);
        $hand = (int) ($validated['mano'] ?? DrawProbability::OPENING_HAND);
        $perTurn = (int) ($validated['pesca'] ?? DrawProbability::DRAW_PER_TURN);

        $deck->load(['cards', 'user']);
        $order = CardOrder::fromRequest($request);
        $order->applyToDeck($deck);
        $main = $deck->cards
            ->reject(fn (Card $card) => in_array($card->type, ['Leader', 'Base']))
            ->values();
        $copies = fn (Card $card): int => (int) $card->pivot->quantity;
        $size = $main->sum($copies);
        $opening = $probability->cardsSeen(1, $hand, $perTurn, $size);

        $rows = $main->map(fn (Card $card) => [
            'card' => $card,
            'copies' => $copies($card),
            'chances' => collect(DrawProbability::TURNS)->mapWithKeys(fn (int $turn) => [
                $turn => $probability->atLeast($size, $copies($card), $probability->cardsSeen($turn, $hand, $perTurn, $size)),
            ])->all(),
        ]);

        $copiesWhere = fn (callable $filter): int => $main->filter($filter)->sum($copies);
        $summary = [
            ['label' => 'Almeno una carta di costo 2 o meno', 'chance' => $probability->atLeast($size, $copiesWhere(fn (Card $c) => $c->cost !== null && $c->cost <= 2), $opening, 1)],
            ['label' => 'Almeno due carte di costo 3 o meno', 'chance' => $probability->atLeast($size, $copiesWhere(fn (Card $c) => $c->cost !== null && $c->cost <= 3), $opening, 2)],
            ['label' => 'Almeno due unità', 'chance' => $probability->atLeast($size, $copiesWhere(fn (Card $c) => $c->type === 'Unità'), $opening, 2)],
        ];
        $expectedByType = $main->groupBy('type')
            ->map(fn ($cards) => $probability->expected($size, $cards->sum($copies), $opening))
            ->sortKeys();

        return view('decks.draws', [
            'order' => $order,
            'deck' => $deck,
            'rows' => $rows,
            'size' => $size,
            'hand' => $hand,
            'perTurn' => $perTurn,
            'turns' => DrawProbability::TURNS,
            'summary' => $summary,
            'expectedByType' => $expectedByType,
            'opening' => $opening,
        ]);
    }

    /**
     * Reindirizza alla sezione statistiche incorporata a fondo pagina nella vista show del mazzo
     */
    public function statistics(string $username, string $deckname, ?int $version = null): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname, $version);
        Gate::authorize('view', $deck);

        $params = ['username' => $username, 'deckname' => $deckname];
        if ($version !== null) {
            $params['version'] = $version;
        }

        return redirect()->route('decks.show', $params)->withFragment('statistiche');
    }

    /**
     * Pagina di deck-building/modifica (riservata esclusivamente al proprietario)
     */
    public function edit(string $username, string $deckname, CardSearch $search): View
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $deck->load(['cards.aspects', 'cards.traits', 'cards.expansionModel', 'sideboard.aspects', 'sideboard.expansionModel', 'leaders', 'baseCard', 'user']);

        $options = $search->filterOptions();
        $options['types'] = collect(Card::DECK_TYPES); // niente segnalini tra i badge del filtro
        $stats = $this->getDeckStatisticsData($deck);
        $order = CardOrder::fromRequest(request()); // l'editor riordina nel browser (sortRows)

        return view('decks.edit', ['deck' => $deck, 'order' => $order] + $options + $stats);
    }

    /**
     * Salvataggio batch delle carte del mazzo (flusso principale di modifica)
     * Riceve l'elenco completo o delta delle carte, aggiunge/aggiorna quelle con quantity > 0
     * e stacca (detach) quelle rimosse o con quantity = 0.
     * Leader e base sono righe di `deck_cards` come le altre: il form deve inviarle sempre (anche per poterle cambiare),
     * altrimenti `sync()` le stacca dal mazzo.
     */
    public function syncCards(Request $request, string $username, string $deckname): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $validated = $request->validate([
            'cards' => ['nullable', 'array'],
            'cards.*.card_id' => ['required_with:cards', Rule::exists('cards', 'id')->whereNull('original_card_id')],
            'cards.*.quantity' => ['required_with:cards', 'integer', 'min:0'],
            'cards.*.sideboard' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $syncData = collect($validated['cards'] ?? [])
            ->filter(fn ($item) => (int) ($item['quantity'] ?? 0) > 0)
            ->keyBy('card_id')
            ->map(fn ($item) => ['quantity' => (int) $item['quantity']])
            ->all();

        $sideboardData = collect($validated['cards'] ?? [])
            ->filter(fn ($item) => (int) ($item['sideboard'] ?? 0) > 0)
            ->keyBy('card_id')
            ->map(fn ($item) => ['quantity' => (int) $item['sideboard']])
            ->all();

        DB::transaction(function () use ($deck, $syncData, $sideboardData) {
            $deck->cards()->sync($syncData);
            $deck->sideboard()->sync($sideboardData);
        });

        $errors = DeckFormatValidatorFactory::make($deck->format)->validate($deck->fresh());

        return redirect()->route('decks.edit', [$username, $deckname])
            ->with('status', 'Modifiche al mazzo salvate con successo.')
            ->with('deck-errors', $errors);
    }

    /**
     * Adds copies of a card: the quantity is added to the one already in the deck, it does not replace it
     * Aggiunge copie di una carta: la quantità si somma a quella già nel mazzo, non la sostituisce
     */
    public function addCard(Request $request, string $username, string $deckname): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $validated = $request->validate([
            'card_id' => ['required', Rule::exists('cards', 'id')->whereNull('original_card_id')],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $current = $deck->cards()->find($validated['card_id'])?->pivot->quantity ?? 0;

        $deck->cards()->syncWithoutDetaching([
            $validated['card_id'] => ['quantity' => $current + $validated['quantity']],
        ]);

        $errors = DeckFormatValidatorFactory::make($deck->format)->validate($deck->fresh());

        return back()->with('deck-errors', $errors);
    }

    public function removeCard(string $username, string $deckname, Card $card): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $deck->cards()->detach($card->id);
        $deck->sideboard()->detach($card->id);

        return back();
    }

    public function toggleAssembled(string $username, string $deckname): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $deck->update(['assembled' => ! $deck->assembled]);

        return back();
    }

    /**
     * Snapshot on-demand: crea una nuova versione (v2, v3...) clonando le carte del mazzo attuale
     */
    public function createVersion(string $username, string $deckname): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $newDeck = $deck->createNextVersion();

        return redirect()->route('decks.edit', [
            'username' => $username,
            'deckname' => $newDeck->name,
        ])->with('status', "Nuova versione v{$newDeck->version} creata con successo.");
    }

    /**
     * Rilegge la sorgente di un mazzo importato da link: se le carte sono cambiate crea una nuova versione
     */
    public function refresh(Request $request, DeckImporter $importer, string $username, string $deckname): RedirectResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);
        abort_if($deck->source_url === null, 404);

        $result = $importer->refresh($deck, $request->user());
        $back = redirect()->route('decks.edit', [$username, $deckname]);

        if ($result['error'] !== null) {
            return $back->with('refresh-error', $result['error'])->with('import-warnings', $result['notFound']);
        }

        $warnings = $result['notFound'];
        if (! $result['changed']) {
            return $back->with('status', 'Il mazzo è già allineato alla sorgente.')->with('import-warnings', $warnings);
        }

        return $back->with('status', "Mazzo aggiornato: creata la versione v{$result['deck']->version}.")
            ->with('deck-errors', DeckFormatValidatorFactory::make($result['deck']->format)->validate($result['deck']->fresh()))
            ->with('import-warnings', $warnings);
    }

    /**
     * Elenca l'intera catena di versioni a cui appartiene il mazzo, dalla più vecchia
     */
    public function versions(string $username, string $deckname): View
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('view', $deck);

        $chain = collect([$deck]);
        for ($d = $deck; $d->previousVersion; $d = $d->previousVersion) {
            $chain->prepend($d->previousVersion);
        }
        for ($d = $deck; $d->nextVersion; $d = $d->nextVersion) {
            $chain->push($d->nextVersion);
        }

        return view('decks.versions', ['deck' => $deck, 'decks' => $chain]);
    }

    /**
     * Searches cards to add to the deck, paginated JSON for the deck-building page (owner only)
     * Cerca carte da aggiungere al mazzo, JSON paginato per la pagina di deck-building (solo proprietario)
     */
    public function searchCards(Request $request, string $username, string $deckname, CardSearch $search): JsonResponse
    {
        $deck = $this->resolveDeck($username, $deckname);
        Gate::authorize('update', $deck);

        $validated = $request->validate([
            'nome' => ['nullable', 'string', 'max:100'],
            'tipi' => ['nullable', 'array'],
            'tipi.*' => ['string', Rule::in(Card::DECK_TYPES)],
            'testo' => ['nullable', 'string', 'max:100'],
            'rarita' => ['nullable', 'array'],
            'rarita.*' => ['string', Rule::in(CardSearch::RARITIES)],
            'arene' => ['nullable', 'array'],
            'arene.*' => ['string', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $filters = $request->only(CardSearch::FILTER_KEYS);
        $filters['tipi'] = ($validated['tipi'] ?? []) ?: Card::DECK_TYPES; // senza tipo scelto: tutti i tipi da mazzo, mai i segnalini

        $cards = $search->apply(Card::with(['aspects', 'expansionModel']), $filters, baseCards: true)->paginate(30); // il numero di pagina lo legge da solo da ?page=

        return response()->json([
            'data' => $cards->getCollection()->map(fn (Card $card) => [
                'id' => $card->id,
                'name' => $card->name,
                'title' => $card->title,
                'type' => $card->type,
                'cost' => $card->cost,
                'number' => $card->number,
                'aspect_order' => $card->aspect_order_key,
                'legal_date' => (string) $card->expansionModel?->legal_date,
                'rotation' => (string) $card->expansionModel?->rotation,
                'expansion' => $card->expansion,
                'label' => $card->snippet,
                'image' => $card->front_art_path ? asset('storage/'.$card->front_art_path) : null,
                'thumb' => CardThumbnails::url($card->front_art_path),
                'url' => route('cards.show', [$card->expansion, $card->number]),
            ])->values(),
            'current_page' => $cards->currentPage(),
            'last_page' => $cards->lastPage(),
            'total' => $cards->total(),
        ]);
    }

    /**
     * Downloads the deck as a TXT or JSON file (public if the deck is public, otherwise owner only)
     * Scarica il mazzo come file TXT o JSON (pubblico se il mazzo è pubblico, altrimenti solo proprietario)
     */
    public function export(DeckExporter $exporter, string $username, string $deckname, string $format, ?int $version = null): Response
    {
        $deck = $this->resolveDeck($username, $deckname, $version);
        Gate::authorize('view', $deck);

        $order = CardOrder::fromRequest(request());
        $content = $format === 'json' ? $exporter->toJson($deck, $order) : $exporter->toText($deck, $order);
        $filename = (Str::slug($deck->name) ?: 'mazzo')."-v{$deck->version}.{$format}";

        return response($content, 200, [
            'Content-Type' => $format === 'json' ? 'application/json' : 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Copia un mazzo visibile (nella versione indicata) come nuovo mazzo privato dell'utente loggato
     */
    public function copy(Request $request, string $username, string $deckname, ?int $version = null): RedirectResponse
    {
        $source = $this->resolveDeck($username, $deckname, $version);
        Gate::authorize('view', $source);

        $user = $request->user();

        // "copia di X", poi "copia di X (2)", "(3)"...: (user_id, name, version) è unico
        $base = Str::limit('copia di '.$source->name, 240, '');
        $name = $base;
        for ($n = 2; Deck::where('user_id', $user->id)->where('name', $name)->exists(); $n++) {
            $name = "{$base} ({$n})";
        }

        // il collegamento alla sorgente si porta dietro solo se richiesto, e solo da un mazzo proprio
        $withSource = $request->boolean('with_source') && $source->user_id === $user->id && $source->source_url !== null;

        $copy = DB::transaction(function () use ($source, $user, $name, $withSource) {
            $copy = Deck::create([
                'user_id' => $user->id,
                'name' => $name,
                'format' => $source->format,
                'is_public' => false,
                'version' => 1,
            ] + ($withSource ? $source->only(['source_url', 'source_deck_id', 'source_synced_at']) : []));

            $copy->tags()->sync($source->tags->pluck('id'));
            $copy->cards()->attach(
                $source->cards->mapWithKeys(fn (Card $card) => [$card->id => ['quantity' => $card->pivot->quantity]])->all()
            );
            $copy->sideboard()->attach($source->sideboardQuantities());

            return $copy;
        });

        return redirect()->route('decks.edit', [$user->name, $copy->name])
            ->with('status', "Copia creata da {$username}/{$source->name} v{$source->version}.");
    }

    /**
     * Carte mancanti / presenti / tutte del mazzo rispetto alla collezione di chi guarda (non del proprietario), con la lista da copiare o scaricare
     */
    public function gap(Request $request, DeckGapCalculator $calculator, ProxySheet $proxySheet, string $username, string $deckname, ?int $version = null): View
    {
        $deck = $this->resolveDeck($username, $deckname, $version);
        Gate::authorize('view', $deck);

        $user = $request->user();
        $mode = in_array($request->query('mostra'), ['tutte', 'presenti'], true) ? $request->query('mostra') : 'mancanti'; // default: mancanti; qualunque altro valore vale "mancanti"
        $gap = $calculator->forDeck($deck, $user);

        // totali in copie, sempre mostrati sopra le liste qualunque sia la modalità
        $summary = [
            'needed' => array_sum($gap['needed']),
            'present' => array_sum($gap['present']),
            'proxy' => array_sum($gap['proxy']),
            'loaned' => array_sum($gap['loaned']),
            'reserved' => array_sum($gap['reservedElsewhere']),
            'missing' => array_sum($gap['missing']),
        ];

        $quantities = match ($mode) {
            'tutte' => ['all' => $gap['needed']],
            'presenti' => ['present' => $gap['present'], 'loaned' => $gap['loaned']],
            default => ['missing' => $gap['missing'], 'reserved' => $gap['reservedElsewhere']],
        };

        // ripartizione delle copie di ogni carta del mazzo (vista "Tutte")
        $breakdown = [];
        foreach ($gap['needed'] as $cardId => $needed) {
            $breakdown[$cardId] = [
                'present' => $gap['present'][$cardId] ?? 0,
                'loaned' => $gap['loaned'][$cardId] ?? 0,
                'proxy' => $gap['proxy'][$cardId] ?? 0,
                'reserved' => $gap['reservedElsewhere'][$cardId] ?? 0,
                'missing' => $gap['missing'][$cardId] ?? 0,
            ];
        }

        // una sola query; `get()` applica l'ordinamento di default di CardBuilder (Leader, Base, aspetti, tipo, costo...) e `keyBy` lo conserva
        $cards = Card::whereIn('id', collect($quantities)->flatMap(fn ($q) => array_keys($q))->unique()->values())
            ->with('expansionModel')->get();
        $order = CardOrder::fromRequest($request);
        $cards = $order->sort($cards)->keyBy('id');

        // prezzi (piano 54): per ogni carta la versione che costa meno, perché in mazzo vale qualunque versione
        $exportIds = collect(['missing', 'reservedElsewhere', 'loaned'])->flatMap(fn ($key) => array_keys($gap[$key]))->unique()->values();
        $prices = (new PriceBook)->cheapest($cards->keys()->merge($exportIds));
        $costs = [
            'missing' => PriceBook::total($gap['missing'], $prices),
            'reserved' => PriceBook::total($gap['reservedElsewhere'], $prices),
            'needed' => PriceBook::total($gap['needed'], $prices),
        ];
        $byPrice = $request->boolean('prezzo');
        if ($byPrice) {
            // prima le più care; a parità (e senza prezzo, in fondo) resta l'ordine scelto
            $cards = $cards->sortByDesc(fn (Card $card) => $prices[$card->id]['price'] ?? -1);
        }

        // varianti acquistabili di ogni carta mostrata (menu del pulsante "Comprata"), per carta originale
        $variants = Card::whereIn('original_card_id', $cards->keys())->orderBy('expansion')->orderBy('variant_type')->get()->groupBy('original_card_id');

        // prestiti dell'utente PER QUESTO MAZZO: righe per carta ("Coperte da prestiti" e vista "Tutte"); i nomi già usati sono quelli di tutti i suoi prestiti (suggerimenti del campo nome)
        $loanLines = CardLoan::where('user_id', $user->id)->where('deck_id', $deck->id)->whereIn('card_id', $cards->keys())
            ->orderBy('lender_name')->get()->groupBy('card_id');
        $lenderNames = CardLoan::where('user_id', $user->id)->distinct()->orderBy('lender_name')->pluck('lender_name');
        // copie prestate per questo mazzo, per persona (pulsanti "Restituisci tutto")
        $deckLenders = CardLoan::where('user_id', $user->id)->where('deck_id', $deck->id)
            ->selectRaw('lender_name, SUM(quantity) as copies')->groupBy('lender_name')->orderBy('lender_name')->pluck('copies', 'lender_name');

        // altri mazzi assemblati che contengono le carte del mazzo (riga "Anche in")
        $otherDecks = $gap['otherDecks'];

        // lista da copiare/scaricare: le copie mancanti del tutto e quelle impegnate altrove contano entrambe come mancanti (anche se c'è una proxy, che dalla pagina si può escludere); i prestiti si aggiungono con la casella
        $exportCards = $order->sort(Card::with('expansionModel')->whereIn('id', $exportIds)->get());
        // cifre del numero più alto di ogni espansione: i numeri si riempiono di zeri fino a quella lunghezza (DB::table, per non applicare l'ordinamento di default di CardBuilder a una query con GROUP BY)
        $maxNumbers = DB::table('cards')->whereNull('original_card_id')->whereIn('expansion', $exportCards->pluck('expansion')->unique()->values())
            ->selectRaw('expansion, MAX(number) as max_number')->groupBy('expansion')->pluck('max_number', 'expansion');
        $exportRows = $exportCards->map(fn (Card $card) => [
            'id' => $card->id,
            'expansion' => $card->expansion,
            'number' => str_pad((string) $card->number, strlen((string) ($maxNumbers[$card->expansion] ?? $card->number)), '0', STR_PAD_LEFT),
            'name' => $card->name,
            'title' => $card->title,
            'rarity' => $card->rarity,
            'missing' => ($gap['missing'][$card->id] ?? 0) + ($gap['reservedElsewhere'][$card->id] ?? 0),
            'reserved' => $gap['reservedElsewhere'][$card->id] ?? 0, // già compresa in `missing`
            'proxy' => $gap['proxy'][$card->id] ?? 0,
            'loaned' => $gap['loaned'][$card->id] ?? 0,
            'price' => $prices[$card->id]['price'] ?? null,
            // immagini per il PDF delle proxy (piano 53): il retro c'è solo per le carte a due facce
            'images' => collect([$card->front_art_path, $card->back_art_path])->filter()
                ->map(fn ($path) => asset('storage/'.$path))->values()->all(),
        ])->values()->all();
        $rarities = collect(['Comune', 'Non Comune', 'Rara', 'Leggendaria', 'Speciale'])
            ->filter(fn ($rarity) => collect($exportRows)->contains('rarity', $rarity))->values()->all();

        // copie già desiderate, mostrate nel riquadro "Aggiungi ai desideri"
        $wishes = $user->wishlistCards()->whereIn('card_id', $exportIds)->pluck('quantity', 'card_id');

        $printTokens = $proxySheet->tokens($user);

        return view('decks.gap', compact('printTokens', 'order', 'wishes', 'deck', 'mode', 'quantities', 'cards', 'summary', 'variants', 'loanLines', 'lenderNames', 'deckLenders', 'breakdown', 'otherDecks', 'exportRows', 'rarities', 'prices', 'costs', 'byPrice'));
    }
}
