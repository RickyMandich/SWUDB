<?php

namespace App\Services;

use App\Models\Card;
use App\Models\User;

/**
 * Cosa si può aggiungere al PDF delle proxy oltre alle carte del mazzo: i segnalini ufficiali e i token dell'utente.
 */
class ProxySheet
{
    /**
     * @return array<int, array{key: string, name: string, detail: string, images: list<string>, custom: bool}>
     */
    public function tokens(User $user): array
    {
        $custom = $user->customTokens()->orderBy('name')->get()->map(fn ($token) => [
            'key' => "custom-{$token->id}",
            'name' => $token->name,
            'detail' => 'Token tuo',
            'images' => [$token->imageUrl()],
            'custom' => true,
        ]);

        // i segnalini sono i tipi che non stanno in un mazzo; lo stesso segnalino ristampato in più set compare una volta sola
        $official = Card::originals()->whereNotIn('type', Card::DECK_TYPES)->whereNotNull('front_art_path')->get()
            ->sortByDesc('id')
            ->unique(fn (Card $card) => implode('|', [$card->type, $card->name, $card->title, $card->power, $card->health]))
            ->sortBy('name')
            ->map(fn (Card $card) => [
                'key' => "card-{$card->id}",
                'name' => $card->name.($card->title ? " - {$card->title}" : ''),
                'detail' => "{$card->type} · {$card->expansion}",
                'images' => collect([$card->front_art_path, $card->back_art_path])->filter()
                    ->map(fn ($path) => asset('storage/'.$path))->values()->all(),
                'custom' => false,
            ]);

        return $custom->concat($official)->values()->all();
    }
}
