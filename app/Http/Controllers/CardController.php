<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Deck;
use App\Services\CardSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CardController extends Controller
{
    /** How many decks the card page lists (the rest is summed up in a line) / Quanti mazzi elenca la scheda (il resto è in una riga) */
    private const USED_IN_DECKS_LIMIT = 12;

    public function index(Request $request, CardSearch $search): View
    {
        $cards = $search
            ->apply(Card::query()->with(['aspects', 'traits', 'price']), $request->only(CardSearch::FILTER_KEYS))
            ->paginate(24)
            ->withQueryString();

        return view('cards.index', [
            'cards' => $cards,
            'filters' => $request->all(),
        ] + $search->filterOptions());
    }

    /**
     * Shows the public detail page for a single card, identified by expansion+number (not cid)
     * Mostra la pagina di dettaglio pubblica di una singola carta, identificata da espansione+numero (non cid)
     */
    public function show(Request $request, string $expansion, int $number): View|RedirectResponse
    {
        $query = Card::with(['aspects', 'traits', 'expansionModel', 'originalCard', 'price'])
            ->where('expansion', $expansion)
            ->where('number', $number);

        $card = (clone $query)->originals()->first() ?? $query->firstOrFail();

        // Una variante/promo si mostra in primo piano (piano 43); la carta base finisce tra le altre versioni.
        // Mazzi e desideri sono sempre della carta base: i mazzi hanno solo originali.
        $base = $card->original_card_id !== null ? $card->originalCard : $card;

        $base->load(['variants' => fn ($q) => $q->orderBy('variant_code')->orderBy('expansion')->orderBy('number'), 'price', 'variants.price']);
        $versions = collect([$base])->merge($base->variants)->reject(fn (Card $version) => $version->id === $card->id)->values();

        // Mazzi che usano la carta: solo l'ultima versione e solo quelli che chi guarda può vedere (i mazzi hanno solo originali)
        $usedIn = Deck::latestVersions()->visibleTo($request->user())
            ->where(fn ($q) => $q->whereHas('cards', fn ($c) => $c->where('cards.id', $base->id))
                ->orWhereHas('sideboard', fn ($c) => $c->where('cards.id', $base->id)));
        $decksCount = (clone $usedIn)->count();
        $decks = $usedIn->with(['user', 'leaders'])
            ->select('decks.*')
            // copie tra mazzo e sideboard
            ->selectRaw('COALESCE((SELECT quantity FROM deck_cards WHERE deck_id = decks.id AND card_id = ?), 0) + COALESCE((SELECT quantity FROM deck_sideboard_cards WHERE deck_id = decks.id AND card_id = ?), 0) as copies', [$base->id, $base->id])
            ->orderByDesc('copies')
            ->latest('decks.updated_at')
            ->limit(self::USED_IN_DECKS_LIMIT)
            ->get();

        // copie desiderate dall'utente (solo con email verificata, come la lista desideri)
        $wished = $request->user()?->hasVerifiedEmail()
            ? (int) $request->user()->wishlistCards()->where('card_id', $base->id)->value('quantity')
            : null;

        return view('cards.show', ['card' => $card, 'base' => $base, 'versions' => $versions, 'decksCount' => $decksCount, 'decks' => $decks, 'decksLimit' => self::USED_IN_DECKS_LIMIT, 'wished' => $wished]);
    }

    public function newReleases(Request $request): View
    {
        $request->validate(['since' => ['nullable', 'date_format:d/m/Y']]);

        $sinceInput = $request->query('since');

        if (! $sinceInput) {
            $maxDate = Card::max('release_date');
            $sinceInput = ($maxDate ? Carbon::parse($maxDate) : Carbon::today())->format('d/m/Y');
        }

        $since = Carbon::createFromFormat('d/m/Y', $sinceInput)->startOfDay()->toDateString();

        // release_date = data di inserimento nel sito: stesso criterio del datepicker, di $dates e del link nella mail
        $cards = Card::where('release_date', '>=', $since)
            ->with('price')
            ->orderBy('cards.release_date')
            ->orderByRaw('(SELECT e.legal_date FROM expansions e WHERE e.expansion = cards.expansion) DESC')
            ->orderBy('cards.expansion')
            ->withDefaultOrder()
            ->paginate(24)
            ->withQueryString();

        $groups = $cards->getCollection()
            ->groupBy(fn (Card $card) => $card->release_date?->format('d/m/Y') ?? 'nd');

        $dates = Card::where('release_date', '>=', $since)
            ->distinct()
            ->count('release_date');

        $firstRelease = Carbon::parse(Card::min('release_date'))->format('d/m/Y');
        $lastRelease = Carbon::parse(Card::max('release_date'))->format('d/m/Y');

        $since = $sinceInput;

        return view('cards.new-releases', compact('cards', 'groups', 'since', 'firstRelease', 'lastRelease', 'dates'));
    }
}
