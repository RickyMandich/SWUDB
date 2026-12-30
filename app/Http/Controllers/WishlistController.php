<?php

namespace App\Http\Controllers;

use App\Enums\CardOrder;
use App\Models\Card;
use App\Models\Deck;
use App\Models\WishlistCard;
use App\Services\CardSearch;
use App\Services\DeckGapCalculator;
use App\Services\WishlistFiller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public const PER_PAGE = 24;

    /**
     * The user's wishlist: cards in the order chosen by the player, buyable variants and the lines to copy or download
     * Lista desideri dell'utente: carte nell'ordine scelto dal giocatore, varianti acquistabili e righe da copiare o scaricare
     */
    public function index(Request $request): View|RedirectResponse
    {
        $wishes = $request->user()->wishlistCards()->pluck('quantity', 'card_id');

        // la pagina mostra 24 carte per volta, per rotazione (default) o per espansione
        $order = CardOrder::fromRequest($request);
        $cards = Card::with(['aspects', 'traits', 'price'])->whereIn('id', $wishes->keys())->orderByCardOrder($order)->paginate(self::PER_PAGE);
        if ($cards->isEmpty() && $cards->total() > 0) {
            return redirect()->route('wishlist.index', ['page' => $cards->lastPage()]); // tolta l'ultima carta dell'ultima pagina
        }
        $variants = Card::whereIn('original_card_id', $cards->pluck('id'))->orderBy('expansion')->orderBy('variant_type')->get()->groupBy('original_card_id');

        // la lista da copiare comprende tutti i desideri, non solo la pagina: query leggera senza modelli
        $wished = Card::whereIn('id', $wishes->keys())->orderByCardOrder($order)->toBase()->get(['id', 'expansion', 'number', 'name', 'title', 'rarity']);

        // cifre del numero più alto di ogni espansione: stessa regola di decks.gap (piano 23), le due logiche vanno tenute uguali
        $maxNumbers = DB::table('cards')->whereNull('original_card_id')->whereIn('expansion', $wished->pluck('expansion')->unique()->values())
            ->selectRaw('expansion, MAX(number) as max_number')->groupBy('expansion')->pluck('max_number', 'expansion');
        $exportRows = $wished->map(fn (object $card) => [
            'expansion' => $card->expansion,
            'number' => str_pad((string) $card->number, strlen((string) ($maxNumbers[$card->expansion] ?? $card->number)), '0', STR_PAD_LEFT),
            'name' => $card->name,
            'title' => $card->title,
            'rarity' => $card->rarity,
            'quantity' => (int) $wishes[$card->id],
        ])->values()->all();
        $rarities = collect(CardSearch::RARITIES)->filter(fn ($rarity) => collect($exportRows)->contains('rarity', $rarity))->values()->all();

        return view('wishlist.index', [
            'order' => $order,
            'cards' => $cards,
            'wishes' => $wishes,
            'variants' => $variants,
            'exportRows' => $exportRows,
            'rarities' => $rarities,
            'exportName' => Str::slug($request->user()->name) ?: 'desideri',
        ]);
    }

    /**
     * Adds or removes wished copies of an original card: the delta is applied to the current quantity (minimum 0, a row at 0 is deleted)
     * Aggiunge o toglie copie desiderate di una carta originale: il delta si applica alla quantità attuale (minimo 0, a 0 la riga si elimina)
     */
    public function adjust(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_id' => ['required', Rule::exists('cards', 'id')->whereNull('original_card_id')], // il desiderio è per carta originale
            'delta' => ['required', 'integer', 'between:-65535,65535', 'not_in:0'],
        ]);

        $key = ['user_id' => $request->user()->id, 'card_id' => $validated['card_id']];

        $total = DB::transaction(function () use ($key, $validated) {
            $row = WishlistCard::where($key)->lockForUpdate()->first();
            $total = max(0, min(65535, ($row?->quantity ?? 0) + (int) $validated['delta'])); // la colonna è unsignedSmallInteger

            if ($total === 0) {
                WishlistCard::where($key)->delete(); // niente righe a zero
            } else {
                WishlistCard::updateOrCreate($key, ['quantity' => $total]);
            }

            return $total;
        });

        return response()->json(['status' => 'ok', 'card_id' => $validated['card_id'], 'quantity' => $total]);
    }

    /**
     * Adds to the wishlist what the user lacks for a deck; the list is computed here from the three choices, not taken from the browser
     * Aggiunge ai desideri quello che all'utente manca per un mazzo; l'elenco si calcola qui dalle tre scelte, non arriva dal browser
     */
    public function fromDeck(Request $request, DeckGapCalculator $calculator, WishlistFiller $filler): JsonResponse
    {
        $validated = $request->validate([
            'deck_id' => ['required', 'integer', 'exists:decks,id'],
            'include_proxy' => ['required', 'boolean'],
            'include_reserved' => ['required', 'boolean'],
            'include_loaned' => ['required', 'boolean'],
        ]);

        $deck = Deck::findOrFail($validated['deck_id']);
        Gate::authorize('view', $deck);

        $quantities = WishlistFiller::fromGap(
            $calculator->forDeck($deck, $request->user()), // collezione di chi guarda, come nella pagina
            $request->boolean('include_proxy'),
            $request->boolean('include_reserved'),
            $request->boolean('include_loaned'),
        );

        return response()->json(['status' => 'ok', 'changed' => $filler->raise($request->user(), $quantities)]);
    }

    /**
     * Completes the collection up to N copies of every card: rewrites the wished quantities (see WishlistFiller::fill)
     * Completa la collezione fino a N copie di ogni carta: riscrive le quantità desiderate (vedi WishlistFiller::fill)
     */
    public function fill(Request $request, WishlistFiller $filler): RedirectResponse
    {
        $validated = $request->validate([
            'copie' => ['required', 'integer', 'between:0,99'],
            'copie_leader_basi' => ['required', 'integer', 'between:0,99'],
        ]);

        $changed = $filler->fill($request->user(), (int) $validated['copie'], (int) $validated['copie_leader_basi']);

        return redirect()->route('wishlist.index')
            ->with('status', "Lista aggiornata: {$changed} desideri aggiunti o aumentati.")
            ->with('status_level', 'success');
    }
}
