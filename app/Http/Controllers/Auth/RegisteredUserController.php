<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WishlistFiller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, WishlistFiller $filler): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'wish_existing' => ['nullable', 'boolean'],
            'wish_future' => ['nullable', 'boolean'],
            'wish_cards' => ['nullable', 'integer', 'between:0,99'],
            'wish_leaders_bases' => ['nullable', 'integer', 'between:0,99'],
        ]);
        $copies = (int) $request->input('wish_cards', 3);
        $leaderBaseCopies = (int) $request->input('wish_leaders_bases', 3);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ] + ($request->boolean('wish_future') ? [
            'wish_new_cards' => $copies,
            'wish_new_leaders_bases' => $leaderBaseCopies,
        ] : []));

        // le due scelte sono indipendenti: "esistenti" riempie ora la lista, "future" resta come impostazione
        if ($request->boolean('wish_existing')) {
            $filler->fill($user, $copies, $leaderBaseCopies);
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('verification.notice', absolute: false));
    }
}
