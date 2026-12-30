<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\UpdateCardPricesJob;
use App\Models\CardPrice;
use App\Services\Cardmarket\CardmarketMatcher;
use App\Services\Cardmarket\CardmarketPriceUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CardPriceController extends Controller
{
    /** Filtri della pagina / page filters */
    private const FILTERS = [
        'guess' => 'Dedotti',
        'unmatched' => 'Senza prodotto',
        'manual' => 'Scelti a mano',
        'auto' => 'Certi',
        'all' => 'Tutti',
    ];

    /**
     * State of the import, pairings to check and set codes of the Cardmarket expansions
     * Stato dell'importazione, abbinamenti da controllare e set delle espansioni Cardmarket
     */
    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('filtro'), self::FILTERS) ? $request->query('filtro') : 'guess';
        $search = trim((string) $request->query('cerca'));

        $prices = CardPrice::query()
            ->join('cards', 'cards.id', '=', 'card_prices.card_id')
            ->where('card_prices.source', CardPrice::SOURCE)
            ->when($filter !== 'all', fn ($q) => $q->where('card_prices.match_status', $filter))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('cards.name', 'like', "%{$search}%")
                ->orWhere('card_prices.name_en', 'like', "%{$search}%")
                ->orWhere('cards.expansion', $search)))
            ->orderBy('cards.expansion')->orderBy('cards.number')
            ->select('card_prices.*')
            ->with('card')
            ->paginate(30)
            ->withQueryString();

        // i prodotti che si possono scegliere: quelli con lo stesso nome inglese
        $keys = $prices->getCollection()->filter(fn ($p) => $p->name_en)->map(fn ($p) => CardmarketMatcher::nameKey($p->name_en))->unique()->values();
        $candidates = DB::table('cardmarket_products')->whereIn('name_key', $keys)->orderBy('expansion_id')->orderBy('id')->get()->groupBy('name_key');

        $expansions = DB::table('cardmarket_expansions')->orderByDesc('id')->get()->map(function ($expansion) {
            $products = DB::table('cardmarket_products')->where('expansion_id', $expansion->id);
            $expansion->products = (clone $products)->count();
            $expansion->sample = (clone $products)->orderBy('id')->limit(3)->pluck('name')->implode(' · ');

            return $expansion;
        });

        $counts = CardPrice::where('source', CardPrice::SOURCE)->selectRaw('match_status, COUNT(*) as total')
            ->groupBy('match_status')->pluck('total', 'match_status');

        return view('admin.prices.index', [
            'prices' => $prices,
            'candidates' => $candidates,
            'expansions' => $expansions,
            'counts' => $counts,
            'filters' => self::FILTERS,
            'filter' => $filter,
            'search' => $search,
            'status' => Cache::get(CardmarketPriceUpdater::STATUS_KEY),
        ]);
    }

    /**
     * Saves the choice for one printing: "product:finish", "none" or "auto"; a hand written id wins
     * Salva la scelta per una stampa: "prodotto:versione", "none" o "auto"; un id scritto a mano vince
     */
    public function update(Request $request, CardPrice $price, CardmarketPriceUpdater $updater): RedirectResponse
    {
        $data = $request->validate([
            'choice' => ['required', 'string', 'regex:/^(auto|none|\d+:(normal|foil))$/'],
            'product_id' => ['nullable', 'integer', 'min:1'],
            'finish' => ['required_with:product_id', Rule::in([CardmarketMatcher::NORMAL, CardmarketMatcher::FOIL])],
        ]);

        if (! empty($data['product_id'])) {
            $updater->assign($price, (int) $data['product_id'], $data['finish']);
        } elseif ($data['choice'] === 'auto') {
            $updater->release($price);
        } elseif ($data['choice'] === 'none') {
            $updater->assign($price, null, null);
        } else {
            [$id, $finish] = explode(':', $data['choice']);
            $updater->assign($price, (int) $id, $finish);
        }

        return back()->with('status', "Abbinamento di {$price->card_id} salvato.")->with('status_level', 'success');
    }

    public function updateExpansion(Request $request, int $expansionId): RedirectResponse
    {
        $data = $request->validate(['set_codes' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9, ]*$/']]);
        $codes = collect(explode(',', (string) ($data['set_codes'] ?? '')))
            ->map(fn (string $code) => strtoupper(trim($code)))->filter()->unique()->implode(',');

        abort_unless(DB::table('cardmarket_expansions')->where('id', $expansionId)->exists(), 404);
        DB::table('cardmarket_expansions')->where('id', $expansionId)->update(['set_codes' => $codes]);

        return back()->with('status', "Espansione Cardmarket {$expansionId} salvata: vale dal prossimo aggiornamento.")->with('status_level', 'success');
    }

    public function refresh(Request $request): RedirectResponse
    {
        UpdateCardPricesJob::dispatch($request->boolean('rematch'));

        return back()->with('status', 'Aggiornamento prezzi avviato: ricarica la pagina tra qualche minuto.')->with('status_level', 'success');
    }
}
