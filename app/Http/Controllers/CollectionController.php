<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\WishlistCard;
use App\Models\CollectionCard;
use App\Services\CardSearch;
use App\Services\SetCompletion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CollectionController extends Controller
{
    /**
     * Possible values of the `stato` parameter: every card, the ones the user owns, the ones the user misses
     * Valori possibili del parametro `stato`: tutte le carte, quelle possedute, quelle mancanti
     */
    public const STATES = ['tutte' => 'Tutte', 'possedute' => 'Possedute', 'mancanti' => 'Mancanti'];

    public function index(Request $request, CardSearch $search): View
    {
        $userId = $request->user()->id;
        $stato = array_key_exists((string) $request->query('stato'), self::STATES) ? $request->query('stato') : 'tutte';

        // con "possedute" o "mancanti" si mostrano solo gli originali: posseduta = una riga di collezione dell'utente per sé o per una sua variante
        $ownedBy = fn ($q) => $q->where('user_id', $userId);

        // stessi filtri e stesse opzioni di /carte (CardController::index): il form <x-cards-filter> li vuole tutti
        $cards = $search
            ->apply(Card::query()->with(['aspects', 'traits']), $request->only(CardSearch::FILTER_KEYS), includeVariants: $stato === 'tutte')
            ->when($stato === 'possedute', fn ($q) => $q->where(
                fn ($q2) => $q2->whereHas('collectionCards', $ownedBy)->orWhereHas('variants.collectionCards', $ownedBy)
            ))
            ->when($stato === 'mancanti', fn ($q) => $q->whereDoesntHave('collectionCards', $ownedBy)->whereDoesntHave('variants.collectionCards', $ownedBy))
            ->with(['collectionCards' => $ownedBy])
            ->paginate(24)->withQueryString();

        return view('collection.index', [
            'cards' => $cards,
            'filters' => $request->all(),
            'stato' => $stato,
            'states' => self::STATES,
        ] + $search->filterOptions());
    }

    /**
     * Completion of each set: owned cards out of the existing ones, with a link to the missing ones
     * Completamento di ogni set: carte possedute su quelle esistenti, con il collegamento alle mancanti
     */
    public function sets(Request $request, SetCompletion $completion): View
    {
        $sets = $completion->forUser($request->user());
        $total = $sets->sum('total');
        $owned = $sets->sum('owned');

        return view('collection.sets', [
            'sets' => $sets,
            'total' => $total,
            'owned' => $owned,
            'percent' => $total > 0 ? $owned / $total * 100.0 : 0.0,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_id' => ['required', 'exists:cards,id'],
            'quantity' => ['required', 'integer', 'min:0', 'max:65535'], // la colonna è unsignedSmallInteger
        ]);

        $key = ['user_id' => $request->user()->id, 'card_id' => $validated['card_id']];

        $wishlistRemoved = false;
        if ((int) $validated['quantity'] === 0) {
            CollectionCard::where($key)->delete(); // niente righe a zero: la somma per card_id resta corretta senza filtrarle ovunque; i desideri non si toccano
        } else {
            CollectionCard::updateOrCreate($key, ['quantity' => $validated['quantity']]);
            $wishlistRemoved = WishlistCard::forgetFor($request->user(), Card::findOrFail($validated['card_id'])); // una carta in collezione esce dai desideri
        }

        return response()->json(['status' => 'ok', 'wishlist_removed' => $wishlistRemoved]);
    }

    /**
     * Adds copies to the collection (sums to the current quantity, it does not replace it): used from the deck gap page
     * Aggiunge copie alla collezione (si somma alla quantità attuale, non la sostituisce): usato dalla pagina delle carte mancanti
     */
    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_id' => ['required', 'exists:cards,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $key = ['user_id' => $request->user()->id, 'card_id' => $validated['card_id']];

        $card = Card::findOrFail($validated['card_id']);

        [$total, $wishlistRemoved] = DB::transaction(function () use ($key, $quantity, $request, $card) {
            $row = CollectionCard::where($key)->lockForUpdate()->first();
            $total = min(65535, ($row?->quantity ?? 0) + $quantity); // la colonna è unsignedSmallInteger

            CollectionCard::updateOrCreate($key, ['quantity' => $total]);

            // qualunque versione entri in collezione toglie tutta la riga dei desideri della carta originale
            return [$total, WishlistCard::forgetFor($request->user(), $card)];
        });

        return response()->json(['status' => 'ok', 'card_id' => $validated['card_id'], 'quantity' => $total, 'wishlist_removed' => $wishlistRemoved]);
    }
}
