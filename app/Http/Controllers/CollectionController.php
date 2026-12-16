<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\WishlistCard;
use App\Models\CollectionCard;
use App\Services\CardSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function index(Request $request, CardSearch $search): View
    {
        // stessi filtri e stesse opzioni di /carte (CardController::index): il form <x-cards-filter> li vuole tutti
        $cards = $search
            ->apply(Card::query()->with(['aspects', 'traits']), $request->only(CardSearch::FILTER_KEYS), includeVariants: true)
            ->with(['collectionCards' => fn ($q) => $q->where('user_id', $request->user()->id)])
            ->paginate(24)->withQueryString();

        return view('collection.index', [
            'cards' => $cards,
            'filters' => $request->all(),
        ] + $search->filterOptions());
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
