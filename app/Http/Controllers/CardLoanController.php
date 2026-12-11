<?php

namespace App\Http\Controllers;

use App\Models\CardLoan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CardLoanController extends Controller
{
    /**
     * Records copies borrowed from someone (free-text name): sums to the line of the same person and card
     * Segna copie prese in prestito da qualcuno (nome libero): si somma alla riga della stessa persona e carta
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_id' => ['required', Rule::exists('cards', 'id')->whereNull('original_card_id')], // per il mazzo una copia prestata vale come l'originale
            'lender_name' => ['required', 'string', 'max:100'], // gli spazi ai lati li toglie il middleware TrimStrings
            'quantity' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);
        $key = [
            'user_id' => $request->user()->id,
            'card_id' => $validated['card_id'],
            'lender_name' => $validated['lender_name'],
        ];

        $total = DB::transaction(function () use ($key, $quantity) {
            $row = CardLoan::where($key)->lockForUpdate()->first();
            $total = min(65535, ($row?->quantity ?? 0) + $quantity); // la colonna è unsignedSmallInteger

            CardLoan::updateOrCreate($key, ['quantity' => $total]);

            return $total;
        });

        return response()->json(['status' => 'ok', 'card_id' => $validated['card_id'], 'quantity' => $total]);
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
}
