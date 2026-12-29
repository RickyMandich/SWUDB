<?php

namespace App\Http\Controllers\Api;

use App\Enums\CardOrder;
use App\Http\Controllers\Controller;
use App\Http\Resources\DeckResource;
use App\Models\Deck;
use Illuminate\Http\Request;

class DeckController extends Controller
{
    public function show(Request $request, string $userName, string $deckName): DeckResource
    {
        $deck = Deck::with('cards.aspects', 'cards.traits', 'sideboard.aspects', 'sideboard.traits')
            ->whereHas('user', fn ($q) => $q->where('name', $userName))
            ->whereDoesntHave('nextVersion')
            ->where('name', $deckName)
            ->where('is_public', true)
            ->firstOrFail();

        return new DeckResource(CardOrder::fromRequest($request)->applyToDeck($deck));
    }
}
