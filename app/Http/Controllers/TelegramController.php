<?php

namespace App\Http\Controllers;

use App\Jobs\ImportCardsFromSwuApiJob;
use App\Models\Card;
use App\Services\TelegramService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TelegramController extends Controller
{
    private const SEARCH_PAGE_SIZE = 5;

    private const SEARCH_TTL_DAYS = 7;

    public function handle(Request $request, TelegramService $telegram): Response
    {
        $secret = (string) config('services.telegram.webhook_secret');
        abort_unless(
            $secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')),
            403
        );

        if ($callback = $request->input('callback_query')) {
            $this->handleCallback($callback, $telegram);

            return response()->noContent();
        }

        $text = trim($request->input('message.text', ''));
        $chatId = $request->input('message.chat.id');
        [$command, $argument] = array_pad(explode(' ', $text, 2), 2, null);

        match ($command) {
            '/scan' => $this->handleScan($chatId, $telegram),
            '/search' => $this->handleSearch($chatId, $argument, $telegram),
            default => $telegram->sendMessage($chatId, 'Comandi disponibili: /scan, /search <nome carta>'),
        };

        return response()->noContent(); // Telegram si aspetta solo un 200, non legge il body
    }

    private function isAdminChat(int|string $chatId): bool
    {
        return (string) $chatId === (string) config('services.telegram.admin_chat_id');
    }

    private function handleScan(int|string $chatId, TelegramService $telegram): void
    {
        if (! $this->isAdminChat($chatId)) {
            $telegram->sendMessage($chatId, 'Comando riservato agli admin.');

            return;
        }
        ImportCardsFromSwuApiJob::dispatch();
        $telegram->sendMessage($chatId, 'Scan avviato, ti aggiorno qui.');
    }

    private function handleSearch(int|string $chatId, ?string $query, TelegramService $telegram): void
    {
        $query = trim((string) $query);

        if ($query === '') {
            $telegram->sendMessage($chatId, 'Uso: /search <nome carta>');

            return;
        }

        $cards = $this->searchPage($query, 1);

        if ($cards->total() === 0) {
            $telegram->sendMessage($chatId, "Nessuna carta trovata per {$query}.");

            return;
        }

        if ($cards->total() === 1) {
            $this->sendSingleCard($chatId, $cards->first(), $telegram);

            return;
        }

        // Il callback_data di un pulsante ha al massimo 64 byte: porta solo un codice, il testo cercato sta in cache
        $code = Str::random(12);
        $this->sendSearchPage($chatId, $code, $query, $cards, $telegram);
    }

    /**
     * Handles the press of a "previous / next page" button
     * Gestisce la pressione di un pulsante "pagina precedente / successiva"
     */
    private function handleCallback(array $callback, TelegramService $telegram): void
    {
        $callbackId = (string) ($callback['id'] ?? '');
        $chatId = $callback['message']['chat']['id'] ?? null;

        if ($chatId === null || ! preg_match('/^s:([A-Za-z0-9]+):([1-9]\d*)$/', (string) ($callback['data'] ?? ''), $matches)) {
            $telegram->answerCallbackQuery($callbackId);

            return;
        }

        [, $code, $page] = $matches;

        // Un tocco alla volta per ricerca: il secondo, mentre il primo sta ancora inviando, viene ignorato
        $lock = Cache::lock("telegram_search_lock:{$code}", 60);

        if (! $lock->get()) {
            $telegram->answerCallbackQuery($callbackId);

            return;
        }

        try {
            $state = Cache::get($this->searchKey($code));

            if (! $state || (string) $state['chat_id'] !== (string) $chatId) {
                $telegram->answerCallbackQuery($callbackId, 'Ricerca scaduta, ripeti /search.');

                return;
            }

            $telegram->answerCallbackQuery($callbackId);

            $cards = $this->searchPage($state['query'], (int) $page);

            // stessa pagina = doppio tocco arrivato in ritardo; pagina vuota = i risultati nel frattempo sono cambiati
            if ((int) $page === $state['page'] || $cards->isEmpty()) {
                return;
            }

            $telegram->deleteMessages($chatId, $state['message_ids']);
            $this->sendSearchPage($chatId, $code, $state['query'], $cards, $telegram);
        } finally {
            $lock->release();
        }
    }

    private function searchPage(string $query, int $page): LengthAwarePaginator
    {
        // l'ordinamento standard del sito lo applica CardBuilder
        return Card::originals()
            ->where('name', 'like', "%{$query}%")
            ->paginate(self::SEARCH_PAGE_SIZE, ['*'], 'page', $page);
    }

    private function sendSingleCard(int|string $chatId, Card $card, TelegramService $telegram): void
    {
        $imageUrl = $this->imageUrl($card);
        $result = $imageUrl
            ? $telegram->sendPhoto($chatId, $imageUrl, $card->name)
            : $telegram->sendMessage($chatId, $card->name);

        if (! $result->successful) {
            $telegram->sendMessage($chatId, $card->name.' — '.$this->cardUrl($card));
        }
    }

    /**
     * Sends the album of one page of results, then the list with links and buttons, and remembers what was sent
     * Invia l'album di una pagina di risultati, poi l'elenco con link e pulsanti, e si ricorda cosa ha inviato
     */
    private function sendSearchPage(int|string $chatId, string $code, string $query, LengthAwarePaginator $cards, TelegramService $telegram): void
    {
        $messageIds = [];

        $photos = $cards->getCollection()
            ->filter(fn (Card $card) => $card->front_art_path)
            ->map(fn (Card $card) => ['url' => $this->imageUrl($card), 'caption' => $card->snippet])
            ->values()
            ->all();

        // un album vuole almeno 2 foto; se l'invio fallisce (es. URL locali) resta l'elenco con i link
        if (count($photos) >= 2) {
            $album = $telegram->sendMediaGroup($chatId, $photos);
            if ($album->successful) {
                $messageIds = array_column($album->raw['result'] ?? [], 'message_id');
            }
        } elseif (count($photos) === 1) {
            $photo = $telegram->sendPhoto($chatId, $photos[0]['url'], $photos[0]['caption']);
            if ($photo->successful && $photo->messageId) {
                $messageIds[] = $photo->messageId;
            }
        }

        $page = $cards->currentPage();
        $lines = ["Risultati per {$query}: {$cards->total()} carte, pagina {$page} di {$cards->lastPage()}"];
        foreach ($cards as $card) {
            $lines[] = "\n{$card->snippet}\n{$this->cardUrl($card)}";
        }

        $buttons = [];
        if ($page > 1) {
            $buttons[] = ['text' => '◀', 'callback_data' => "s:{$code}:".($page - 1)];
        }
        if ($cards->hasMorePages()) {
            $buttons[] = ['text' => '▶', 'callback_data' => "s:{$code}:".($page + 1)];
        }

        $options = ['link_preview_options' => ['is_disabled' => true]];
        if ($buttons) {
            $options['reply_markup'] = ['inline_keyboard' => [$buttons]];
        }

        $list = $telegram->sendMessage($chatId, implode("\n", $lines), $options);
        if ($list->successful && $list->messageId) {
            $messageIds[] = $list->messageId;
        }

        Cache::put($this->searchKey($code), [
            'chat_id' => $chatId,
            'query' => $query,
            'page' => $page,
            'message_ids' => $messageIds,
        ], now()->addDays(self::SEARCH_TTL_DAYS));
    }

    private function searchKey(string $code): string
    {
        return "telegram_search:{$code}";
    }

    // Telegram vuole un URL assoluto e pubblico, non il path relativo salvato in database
    private function imageUrl(Card $card): ?string
    {
        return $card->front_art_path ? asset('storage/'.$card->front_art_path) : null;
    }

    private function cardUrl(Card $card): string
    {
        return route('cards.show', ['expansion' => $card->expansion, 'number' => $card->number]);
    }
}
