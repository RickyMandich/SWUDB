<x-guest-layout :title="__('Register')">
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        {{-- Lista desideri: chi fa la collezione può riempirla subito e/o farsi aggiungere le carte future (piano 38) --}}
        <details class="mt-4 rounded-md border border-gray-300 p-3 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300"
            @if (old('wish_existing') || old('wish_future') || $errors->hasAny(['wish_cards', 'wish_leaders_bases'])) open @endif>
            <summary class="cursor-pointer font-medium">Opzioni avanzate</summary>

            <label class="mt-3 flex items-center gap-2">
                <input type="checkbox" name="wish_existing" value="1" @checked(old('wish_existing'))
                    class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                Aggiungi alla lista desideri tutte le carte che esistono
            </label>
            <label class="mt-2 flex items-center gap-2">
                <input type="checkbox" name="wish_future" value="1" @checked(old('wish_future'))
                    class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                Aggiungi in futuro le carte che usciranno
            </label>

            <div class="mt-3 flex flex-wrap gap-4">
                <div>
                    <x-input-label for="wish_cards" value="Copie delle carte del mazzo" />
                    <x-text-input id="wish_cards" name="wish_cards" type="number" min="0" max="99" class="mt-1 block w-24" :value="old('wish_cards', 3)" />
                </div>
                <div>
                    <x-input-label for="wish_leaders_bases" value="Copie di leader e basi" />
                    <x-text-input id="wish_leaders_bases" name="wish_leaders_bases" type="number" min="0" max="99" class="mt-1 block w-24" :value="old('wish_leaders_bases', 3)" />
                </div>
            </div>
            <x-input-error :messages="$errors->get('wish_cards')" class="mt-2" />
            <x-input-error :messages="$errors->get('wish_leaders_bases')" class="mt-2" />
        </details>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-hidden focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
