<x-app-layout title="Collezione">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">La mia collezione</h2>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('wishlist.index') }}"><x-secondary-button type="button">Lista desideri</x-secondary-button></a>
                <a href="{{ route('collection.value') }}"><x-secondary-button type="button">Quanto vale</x-secondary-button></a>
                <a href="{{ route('collection.sets') }}"><x-secondary-button type="button">Completamento dei set</x-secondary-button></a>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 pt-6">
        {{-- Tutte / Possedute / Mancanti: link GET che conservano i filtri; possedute e mancanti mostrano solo le carte originali --}}
        <nav aria-label="Stato" class="inline-flex overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
            @foreach ($states as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['stato' => $key, 'page' => null]) }}"
                    @if ($stato === $key) aria-current="page" @endif
                    class="px-4 py-2 text-sm font-medium transition-colors {{ $stato === $key ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }} {{ $loop->first ? '' : 'border-l border-gray-200 dark:border-gray-700' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        @if ($stato !== 'tutte')
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Si contano le carte originali: averne una qualunque versione vale come averla.</p>
        @endif
    </div>

    <div class="mx-auto max-w-5xl px-4 py-6">
        <x-cards-filter :aspects="$aspects" :traits="$traits" :types="$types" :expansions="$expansions" :rarities="$rarities" :arenas="$arenas" :filters="$filters"
            :bounds="$bounds" :action="route('collection.index')" />
    </div>

    <x-flash-message />

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-4 px-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($cards as $card)
            @php($owned = $card->collectionCards->first()?->quantity ?? 0)
            @php($baseId = $card->original_card_id ?? $card->id)
            <div class="h-full">
                <x-card :card="$card">
                    <div class="rounded-lg border border-gray-200 bg-white p-2 dark:border-gray-700 dark:bg-gray-800">
                        <label class="block text-center text-xs text-gray-500 dark:text-gray-400">
                            {{ $card->variant_type ?? 'Originale' }}: copie possedute
                            <input type="number" min="0" max="65535" value="{{ $owned }}" data-collection
                                data-card="{{ $card->id }}" data-base="{{ $baseId }}"
                                class="mt-1 w-full rounded border-gray-300 text-center text-sm text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                        </label>
                        <div class="mt-2 flex items-center justify-center gap-3 text-sm text-gray-800 dark:text-gray-100">
                            <button type="button" data-wish data-card="{{ $baseId }}" data-delta="-1" aria-label="Togli un desiderio"
                                class="rounded-md border border-gray-300 px-2 py-1 font-semibold hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:hover:bg-gray-700">−</button>
                            <span>Desiderate: <strong data-wish-count="{{ $baseId }}">{{ $wishes[$baseId] ?? 0 }}</strong></span>
                            <button type="button" data-wish data-card="{{ $baseId }}" data-delta="1" aria-label="Desidera una copia in più"
                                class="rounded-md border border-gray-300 px-2 py-1 font-semibold hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:hover:bg-gray-700">+</button>
                        </div>
                    </div>
                </x-card>
            </div>
        @endforeach
        @if ($cards->isEmpty())
            <p class="col-span-full text-center text-gray-800 dark:text-gray-200">Non ho trovato carte che soddisfino
                tutti i criteri di ricerca.</p>
        @endif
    </div>

    <div class="mx-auto max-w-7xl px-4 py-6">
        <x-price-source class="mb-3" />
        {{ $cards->links() }}
    </div>

    <script>
        // Classi scritte per esteso (niente concatenazioni), così Tailwind le rileva leggendo il sorgente
        const BORDER_DEFAULT = ['border-gray-300', 'dark:border-gray-600'];
        const BORDER_WARNING = ['border-yellow-500', 'dark:border-yellow-500'];
        const BORDER_ERROR = ['border-red-500', 'dark:border-red-500'];

        // Toglie le classi di bordo correnti e applica quelle richieste (default se omesse)
        const setBorder = (input, classes = BORDER_DEFAULT) => {
            input.classList.remove(...BORDER_DEFAULT, ...BORDER_WARNING, ...BORDER_ERROR);
            input.classList.add(...classes);
        };

        // Il desiderio è della carta originale: si aggiorna il numero su tutte le sue versioni in pagina
        const showWish = (cardId, quantity) => document.querySelectorAll('[data-wish-count]').forEach((element) => {
            if (element.dataset.wishCount === cardId) element.textContent = quantity;
        });

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('button[data-wish]');
            if (!button) return;
            button.disabled = true;
            try {
                const response = await fetch("{{ route('wishlist.adjust') }}", {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        card_id: button.dataset.card,
                        delta: parseInt(button.dataset.delta, 10),
                    }),
                });
                if (!response.ok) throw new Error(response.status);
                showWish(button.dataset.card, (await response.json()).quantity);
            } catch (e) {
                alert('Salvataggio non riuscito, riprova.');
            }
            button.disabled = false;
        });

        document.addEventListener('change', async (event) => {
            const input = event.target.closest('input[data-collection]');
            if (!input) return;
            setBorder(input);
            const quantity = Math.max(0, parseInt(input.value, 10) || 0);
            if (quantity != input.value) {
                console.log("valore valido e valore inserito diversi, rispettivamente " + quantity + " e " +
                    input.value);
                setBorder(input, BORDER_WARNING);
            } else {
                console.log("valore valido e valore inserito uguali, rispettivamente " + quantity + " e " +
                    input.value);
            }
            input.value = quantity;
            try {
                const response = await fetch("{{ route('collection.update') }}", {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        card_id: input.dataset.card,
                        quantity,
                    }),
                });
                if (!response.ok) throw new Error(response.status);
                const { wishlist_quantity: wished } = await response.json();
                if (wished !== null) showWish(input.dataset.base, wished);
            } catch (e) {
                // salvataggio non riuscito: il valore a schermo non è quello nel database
                setBorder(input, BORDER_ERROR);
            }
        });
    </script>
</x-app-layout>
