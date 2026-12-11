<?php

namespace App\Http\Controllers;

use App\Models\ProxyCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProxyController extends Controller
{
    /**
     * Adds or removes proxies of an original card: the delta is applied to the current quantity (minimum 0, a row at 0 is deleted)
     * Aggiunge o toglie proxy di una carta originale: il delta si applica alla quantità attuale (minimo 0, a 0 la riga si elimina)
     */
    public function adjust(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_id' => ['required', Rule::exists('cards', 'id')->whereNull('original_card_id')], // una proxy non ha varianti
            'delta' => ['required', 'integer', 'between:-65535,65535', 'not_in:0'],
        ]);

        $key = ['user_id' => $request->user()->id, 'card_id' => $validated['card_id']];

        $total = DB::transaction(function () use ($key, $validated) {
            $row = ProxyCard::where($key)->lockForUpdate()->first();
            $total = max(0, min(65535, ($row?->quantity ?? 0) + (int) $validated['delta'])); // la colonna è unsignedSmallInteger

            if ($total === 0) {
                ProxyCard::where($key)->delete(); // niente righe a zero
            } else {
                ProxyCard::updateOrCreate($key, ['quantity' => $total]);
            }

            return $total;
        });

        return response()->json(['status' => 'ok', 'card_id' => $validated['card_id'], 'quantity' => $total]);
    }
}
