<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\WishlistCard;
use App\Services\CardSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WishlistController extends Controller
{
    /**
     * The user's wishlist: cards in the default order, buyable variants and the lines to copy or download
     * Lista desideri dell'utente: carte nell'ordine di default, varianti acquistabili e righe da copiare o scaricare
     */
    public function index(Request $request): View
    {
        $wishes = $request->user()->wishlistCards()->pluck('quantity', 'card_id');

        // `get()` applica l'ordinamento di default di CardBuilder e `keyBy` lo conserva
        $cards = Card::with(['aspects', 'traits'])->whereIn('id', $wishes->keys())->get()->keyBy('id');
        $variants = Card::whereIn('original_card_id', $cards->keys())->orderBy('expansion')->orderBy('variant_type')->get()->groupBy('original_card_id');

        // cifre del numero più alto di ogni espansione: stessa regola di decks.gap (piano 23), le due logiche vanno tenute uguali
        $maxNumbers = DB::table('cards')->whereNull('original_card_id')->whereIn('expansion', $cards->pluck('expansion')->unique()->values())
            ->selectRaw('expansion, MAX(number) as max_number')->groupBy('expansion')->pluck('max_number', 'expansion');
        $exportRows = $cards->map(fn (Card $card) => [
            'expansion' => $card->expansion,
            'order' => (int) $card->number,
            'number' => str_pad((string) $card->number, strlen((string) ($maxNumbers[$card->expansion] ?? $card->number)), '0', STR_PAD_LEFT),
            'name' => $card->name,
            'title' => $card->title,
            'rarity' => $card->rarity,
            'quantity' => (int) $wishes[$card->id],
        ])->sort(fn ($a, $b) => [$a['expansion'], $a['order']] <=> [$b['expansion'], $b['order']])->values()->all();
        $rarities = collect(CardSearch::RARITIES)->filter(fn ($rarity) => collect($exportRows)->contains('rarity', $rarity))->values()->all();

        return view('wishlist.index', [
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
}
