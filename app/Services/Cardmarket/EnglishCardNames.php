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
     * One API page at a time: there are hundreds, so nothing is kept between them.
     * Una pagina dell'API alla volta: sono centinaia, quindi tra una e l'altra non si tiene niente.
     *
     * @return \Generator<int, array{last: int, names: array{swu_id: array<string, string>, cid: array<string, string>}}>
     *                                                                                                                    numero di pagina => ultima pagina e nomi "Titolo, Sottotitolo" per identificativo
     */
    public function pages(int $from = 1): \Generator
    {
        $page = max(1, $from);

        do {
            [$names, $last] = $this->page($page);
            // il client HTTP lascia cicli di riferimenti con dentro l'intera risposta: senza raccolta esplicita
            // la memoria cresce a ogni pagina fino al limite di PHP
            gc_collect_cycles();

            yield $page => ['last' => $last, 'names' => $names];
        } while (++$page <= $last);
    }

    /** @return array{0: array{swu_id: array<string, string>, cid: array<string, string>}, 1: int} */
    private function page(int $page): array
    {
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

        $mapper = new SwuCardMapper;
        $names = ['swu_id' => [], 'cid' => []];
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

        return [$names, max(1, ...array_values(array_map(fn (array $group) => (int) ($group['totalPages'] ?? 0), $groups)))];
    }
}
