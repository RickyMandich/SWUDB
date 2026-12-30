<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CollectionCard;
use App\Models\WishlistCard;
use App\Services\CardSearch;
use App\Services\CollectionValue;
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
            ->apply(Card::query()->with(['aspects', 'traits', 'price']), $request->only(CardSearch::FILTER_KEYS), includeVariants: $stato === 'tutte', baseCards: true)
            ->when($stato === 'possedute', fn ($q) => $q->where(
                fn ($q2) => $q2->whereHas('collectionCards', $ownedBy)->orWhereHas('variants.collectionCards', $ownedBy)
            ))
            ->when($stato === 'mancanti', fn ($q) => $q->whereDoesntHave('collectionCards', $ownedBy)->whereDoesntHave('variants.collectionCards', $ownedBy))
            ->with(['collectionCards' => $ownedBy])
            ->paginate(24)->withQueryString();

        // copie desiderate delle carte in pagina: il desiderio è della carta originale, le varianti mostrano lo stesso numero
        $baseIds = $cards->getCollection()->map(fn (Card $card) => $card->original_card_id ?? $card->id)->unique()->values();
        $wishes = $request->user()->wishlistCards()->whereIn('card_id', $baseIds)->pluck('quantity', 'card_id');

        return view('collection.index', [
            'cards' => $cards,
            'wishes' => $wishes,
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
        $quantity = (int) $validated['quantity'];
        $card = Card::findOrFail($validated['card_id']);

        $wishLeft = DB::transaction(function () use ($key, $quantity, $request, $card) {
            $previous = (int) CollectionCard::where($key)->lockForUpdate()->value('quantity');

            if ($quantity === 0) {
                CollectionCard::where($key)->delete(); // niente righe a zero: la somma per card_id resta corretta senza filtrarle ovunque
            } else {
                CollectionCard::updateOrCreate($key, ['quantity' => $quantity]);
            }

            // solo le copie in più abbassano il desiderio; abbassare la collezione non lo tocca
            return $quantity > $previous
                ? WishlistCard::consume($request->user(), $card, $quantity - $previous)
                : null;
        });

        return response()->json(['status' => 'ok'] + $this->wishPayload($wishLeft));
    }

    /**
     * Wishlist part of the JSON answer: `wishlist_quantity` is null when the wishes were not touched
     * Parte della risposta JSON sui desideri: `wishlist_quantity` è null quando i desideri non sono stati toccati
     *
     * @return array{wishlist_removed: bool, wishlist_quantity: int|null}
     */
    private function wishPayload(?int $left): array
    {
        return ['wishlist_removed' => $left === 0, 'wishlist_quantity' => $left];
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

        [$total, $wishLeft] = DB::transaction(function () use ($key, $quantity, $request, $card) {
            $row = CollectionCard::where($key)->lockForUpdate()->first();
            $previous = (int) ($row?->quantity ?? 0);
            $total = min(65535, $previous + $quantity); // la colonna è unsignedSmallInteger

            CollectionCard::updateOrCreate($key, ['quantity' => $total]);

            // qualunque versione entri in collezione abbassa il desiderio della carta originale delle copie davvero aggiunte
            return [$total, $total > $previous ? WishlistCard::consume($request->user(), $card, $total - $previous) : null];
        });

        return response()->json(['status' => 'ok', 'card_id' => $validated['card_id'], 'quantity' => $total] + $this->wishPayload($wishLeft));
    }

    /**
     * What the user's collection is worth, with the most expensive cards
     * Quanto vale la collezione dell'utente, con le carte più costose
     */
    public function value(Request $request, CollectionValue $value): View
    {
        return view('collection.value', $value->for($request->user()));
    }
}
