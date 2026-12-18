<?php

namespace App\Http\Controllers;

use App\Models\CardLoan;
use App\Models\Deck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CardLoanController extends Controller
{
    /**
     * Records copies borrowed from someone (free-text name) for ONE deck: sums to the line of the same deck, person and card
     * Segna copie prese in prestito da qualcuno (nome libero) per UN mazzo: si somma alla riga dello stesso mazzo, persona e carta
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_id' => ['required', Rule::exists('cards', 'id')->whereNull('original_card_id')], // per il mazzo una copia prestata vale come l'originale
            'deck_id' => ['required', 'integer', 'exists:decks,id'],
            'lender_name' => ['required', 'string', 'max:100'], // gli spazi ai lati li toglie il middleware TrimStrings
            'quantity' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        // si può segnare un prestito solo su un mazzo che si può vedere (la pagina delle carte mancanti funziona anche sui mazzi degli altri)
        Gate::authorize('view', Deck::findOrFail($validated['deck_id']));

        $quantity = (int) ($validated['quantity'] ?? 1);
        $key = [
            'user_id' => $request->user()->id,
            'deck_id' => $validated['deck_id'],
            'card_id' => $validated['card_id'],
            'lender_name' => $validated['lender_name'],
        ];

        $total = DB::transaction(function () use ($key, $quantity) {
            $row = CardLoan::where($key)->lockForUpdate()->first();
            $total = min(65535, ($row?->quantity ?? 0) + $quantity); // la colonna è unsignedSmallInteger

            CardLoan::updateOrCreate($key, ['quantity' => $total]);

            return $total;
        });

        return response()->json(['status' => 'ok', 'card_id' => $validated['card_id'], 'deck_id' => (int) $validated['deck_id'], 'quantity' => $total]);
    }

    /**
     * Cards given back: the whole line is deleted (at the end of a tournament the loans are removed, not archived)
     * Carte restituite: si elimina tutta la riga (a fine torneo i prestiti si cancellano, non si archiviano)
     */
    public function destroy(Request $request, CardLoan $loan): JsonResponse
    {
        abort_unless($loan->user_id === $request->user()->id, 403);

        $loan->delete();

        return response()->json(['status' => 'ok']);
    }

    /**
     * Gives back everything borrowed from one person for ONE deck
     * Restituisce in un colpo tutto quello che una persona ha prestato per UN mazzo
     */
    public function destroyFromLender(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'deck_id' => ['required', 'integer'],
            'lender_name' => ['required', 'string', 'max:100'],
        ]);

        // il filtro sull'utente basta: si toccano solo i propri prestiti
        $deleted = CardLoan::where('user_id', $request->user()->id)
            ->where('deck_id', $validated['deck_id'])
            ->where('lender_name', $validated['lender_name'])
            ->delete();

        return response()->json(['status' => 'ok', 'deleted' => $deleted]);
    }
}
