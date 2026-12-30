<?php

namespace App\Services\Cardmarket;

use App\Services\SwuCardMapper;
use Illuminate\Support\Facades\Http;

/**
 * English names of every printing, from the official API (the import saves the Italian ones; Cardmarket uses English).
 * Nomi inglesi di ogni stampa, dall'API ufficiale (l'import salva quelli italiani; Cardmarket usa l'inglese).
 */
class EnglishCardNames
{
    /**
     * @return array{swu_id: array<string, string>, cid: array<string, string>} nome "Titolo, Sottotitolo" per identificativo
     */
    public function all(): array
    {
        $names = ['swu_id' => [], 'cid' => []];
        $mapper = new SwuCardMapper;
        $page = 1;

        do {
            $response = Http::timeout(60)->retry(3, 2000, throw: false)->get(config('services.swu.api_url'), [
                'locale' => 'en',
                'page' => $page,
                'limit' => (int) config('services.swu.page_limit'),
                'sort' => config('services.swu.sort'),
                'filters[printingType]' => 'all',
            ]);

            $payload = $response->json() ?? [];
            $groups = array_intersect_key($payload, array_flip(['leaders', 'bases', 'other']));
            if ($response->failed() || $groups === []) {
                throw new \RuntimeException("Nomi inglesi, pagina {$page}: risposta API non valida ({$response->status()})");
            }

            foreach ($groups as $group) {
                foreach ($group['docs'] ?? [] as $doc) {
                    $data = $mapper->map($doc);
                    $name = trim((string) $data['name'].($data['title'] ? ', '.$data['title'] : ''));
                    foreach (['swu_id', 'cid'] as $key) {
                        if ($name !== '' && $data[$key]) {
                            $names[$key][$data[$key]] = $name;
                        }
                    }
                }
            }

            $lastPage = max(1, ...array_values(array_map(fn (array $group) => (int) ($group['totalPages'] ?? 0), $groups)));
        } while (++$page <= $lastPage);

        return $names;
    }
}
