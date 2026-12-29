<?php

namespace App\Services;

use App\Enums\CardOrder;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Support\Collection;

class DeckExporter
{
    /**
     * Plain-text export: sections Leaders / Base / Deck / Sideboard, one "{copies} | {name}[ | {title}]" line per card
     * Export in testo: sezioni Leaders / Base / Deck / Sideboard, una riga "{copie} | {nome}[ | {titolo}]" per carta
     */
    public function toText(Deck $deck, CardOrder $order = CardOrder::Rotation): string
    {
        $order->applyToDeck($deck->loadMissing('user'));
        [$leaders, $bases, $main] = $this->split($deck);

        $line = fn (Card $card): string => $card->pivot->quantity.' | '.$card->name.($card->title ? ' | '.$card->title : '');

        $sections = [];
        foreach (['Leaders' => $leaders, 'Base' => $bases, 'Deck' => $main] as $title => $cards) {
            if ($cards->isNotEmpty()) {
                $sections[] = $title."\n".$cards->map($line)->implode("\n");
            }
        }

        $sideboard = $this->sideboardCards($deck);
        if ($sideboard->isNotEmpty()) {
            $sections[] = "Sideboard\n".$sideboard->map($line)->implode("\n");
        }

        return implode("\n\n", $sections)."\n";
    }

    /**
     * JSON export in the official format (ids are "{EXPANSION}_{number}", number padded to 3 digits as swudb.com does)
     * Export JSON nel formato ufficiale (gli id sono "{ESPANSIONE}_{numero}", numero a 3 cifre come fa swudb.com)
     */
    public function toJson(Deck $deck, CardOrder $order = CardOrder::Rotation): string
    {
        $order->applyToDeck($deck->loadMissing('user'));
        [$leaders, $bases, $main] = $this->split($deck);

        $entry = fn (Card $card): array => [
            'id' => sprintf('%s_%03d', $card->expansion, $card->number),
            'count' => (int) $card->pivot->quantity,
        ];

        $data = ['metadata' => ['name' => $deck->name, 'author' => $deck->user->name]];

        if ($leaders->isNotEmpty()) {
            $data['leader'] = $entry($leaders[0]);
        }
        if ($leaders->count() > 1) {
            $data['secondleader'] = $entry($leaders[1]); // Twin Suns
        }
        if ($bases->isNotEmpty()) {
            $data['base'] = $entry($bases[0]);
        }
        $data['deck'] = $main->map($entry)->all();

        $sideboard = $this->sideboardCards($deck);
        if ($sideboard->isNotEmpty()) {
            $data['sideboard'] = $sideboard->map($entry)->all();
        }

        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /** Sideboard, already in the order asked / Sideboard, già nell'ordine richiesto */
    private function sideboardCards(Deck $deck): Collection
    {
        $deck->loadMissing('sideboard');

        return $deck->sideboard;
    }

    /**
     * Leaders, bases and the rest of the deck, each in the order asked
     * Leader, basi e resto del mazzo, ognuno nell'ordine richiesto
     *
     * @return array{0: Collection<int, Card>, 1: Collection<int, Card>, 2: Collection<int, Card>}
     */
    private function split(Deck $deck): array
    {
        $deck->loadMissing('cards', 'user');

        $cards = $deck->cards;

        return [
            $cards->where('type', 'Leader')->values(),
            $cards->where('type', 'Base')->values(),
            $cards->reject(fn (Card $card) => in_array($card->type, ['Leader', 'Base']))->values(),
        ];
    }
}
