<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Carte nuove nella lista desideri</h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Quante copie desiderare di ogni carta che verrà aggiunta al sito. Con 0 non viene aggiunto nulla.
            Per le carte già uscite usa "Completa la collezione" nella <a href="{{ route('wishlist.index') }}" class="underline">lista desideri</a>.
        </p>
    </header>

    <form method="post" action="{{ route('profile.wishlist') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="wish_new_cards" value="Carte del mazzo" />
            <x-text-input id="wish_new_cards" name="wish_new_cards" type="number" min="0" max="99" class="mt-1 block w-28" :value="old('wish_new_cards', $user->wish_new_cards ?? 0)" required />
            <x-input-error class="mt-2" :messages="$errors->get('wish_new_cards')" />
        </div>

        <div>
            <x-input-label for="wish_new_leaders_bases" value="Leader e basi" />
            <x-text-input id="wish_new_leaders_bases" name="wish_new_leaders_bases" type="number" min="0" max="99" class="mt-1 block w-28" :value="old('wish_new_leaders_bases', $user->wish_new_leaders_bases ?? 0)" required />
            <x-input-error class="mt-2" :messages="$errors->get('wish_new_leaders_bases')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'wishlist-settings-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600 dark:text-gray-400">{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
