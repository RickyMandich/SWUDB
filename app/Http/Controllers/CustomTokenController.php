<?php

namespace App\Http\Controllers;

use App\Models\CustomToken;
use App\Services\CustomTokenImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomTokenController extends Controller
{
    public function index(Request $request): View
    {
        $tokens = $request->user()->customTokens()->orderBy('name')->get();

        return view('tokens.index', compact('tokens'));
    }

    public function store(Request $request, CustomTokenImage $images): RedirectResponse
    {
        $user = $request->user();

        if ($user->customTokens()->count() >= CustomToken::MAX_PER_USER) {
            return back()->withErrors(['image' => 'Hai raggiunto il massimo di '.CustomToken::MAX_PER_USER.' token: eliminane uno prima di aggiungerne altri.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            // il limite in pixel evita di finire la memoria di PHP quando si ridimensiona
            'image' => ['bail', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=3000,max_height=3000', function ($attribute, $value, $fail) {
                [$width, $height] = getimagesize($value->getRealPath()) ?: [0, 0];

                if (min($width, $height) < 250) {
                    $fail('L\'immagine è troppo piccola: il lato corto deve essere almeno di 250 pixel.');
                } elseif (! CustomTokenImage::hasCardRatio($width, $height)) {
                    $fail("L'immagine deve avere le proporzioni di una carta (63×88, verticale o orizzontale): la tua è {$width}×{$height}.");
                }
            }],
        ], [
            'image.max' => 'L\'immagine può pesare al massimo 5 MB.',
            'image.dimensions' => 'L\'immagine può essere al massimo di 3000 pixel per lato.',
        ], ['name' => 'nome', 'image' => 'immagine']);

        $user->customTokens()->create([
            'name' => $validated['name'],
            'image_path' => $images->store($request->file('image'), $user->id),
        ]);

        return redirect()->route('tokens.index')->with('status', 'Token aggiunto.')->with('status_level', 'success');
    }

    public function destroy(Request $request, CustomToken $token): RedirectResponse
    {
        abort_unless($token->user_id === $request->user()->id, 403);

        $token->delete(); // il file lo cancella il modello

        return redirect()->route('tokens.index')->with('status', 'Token eliminato.')->with('status_level', 'success');
    }
}
