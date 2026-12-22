<?php

namespace App\Http\Controllers;

use App\Services\ReprintFinder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReprintController extends Controller
{
    /**
     * Public page of the cards printed in more than one set, optionally for one set only
     * Pagina pubblica delle carte stampate in più set, volendo di un solo set
     */
    public function index(Request $request, ReprintFinder $finder): View
    {
        $filters = $request->validate([
            'set' => ['nullable', 'string', 'max:10'],
            'solo_base' => ['nullable', 'boolean'],
        ]);

        $baseOnly = (bool) ($filters['solo_base'] ?? false);
        $selected = $filters['set'] ?? null;
        $all = $finder->bySet($baseOnly);

        return view('cards.reprints', [
            'sets' => $all->keys(),
            'sections' => $selected ? $all->only([$selected]) : $all,
            'selected' => $selected,
            'baseOnly' => $baseOnly,
        ]);
    }
}
