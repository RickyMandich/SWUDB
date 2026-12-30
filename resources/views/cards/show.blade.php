<x-app-layout :title="$card->name" :description="$card->snippet"
    :image="$card->front_art_path ? Storage::url($card->front_art_path) : null">

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            {{ $card->snippet }}
        </h2>
    </x-slot>

    <div class="p-4">

        {{-- Contenitore principale --}}
        <x-bladewind.card has_shadow="true" radius="large" no_padding="true" class="bg-white dark:bg-gray-800">

            {{-- Immagine + dati --}}
            <div class="flex flex-col gap-6 p-5 md:flex-row md:items-start">

                {{-- Immagine --}}
                <div class="w-full md:w-auto md:max-w-md" x-data="{ angle: 0 }">
                    <x-bladewind.card compact="true" has_shadow="false" radius="medium"
                        class="bg-white dark:bg-gray-800">
                        @if ($card->back_art_path)
                            <div class="mb-3 flex items-center justify-center">
                                <x-bladewind.button x-on:click="angle += 180">
                                    Gira la carta
                                </x-bladewind.button>
                            </div>
                        @endif

                        <div class="perspective-distant">
                            <div class="grid transform-3d transition-transform duration-500 motion-reduce:transition-none"
                                :style="{ transform: 'rotate3d(1, 1, 0, ' + angle + 'deg)' }">
                                @if ($card->front_art_path)
                                    <img src="{{ Storage::url($card->front_art_path) }}" alt="{{ $card->name }}"
                                        class="col-start-1 row-start-1 block h-auto w-full self-center rounded-lg backface-hidden"
                                        loading="lazy">
                                @else
                                    <div
                                        class="flex aspect-[5/7] w-full items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-700 text-xs text-gray-500 dark:text-gray-400 col-start-1 row-start-1">
                                        Immagine non disponibile
                                    </div>
                                @endif
                                @if ($card->back_art_path)
                                    <img src="{{ Storage::url($card->back_art_path) }}"
                                        alt="{{ $card->name }} (retro)"
                                        class="col-start-1 row-start-1 block h-auto w-full rounded-lg backface-hidden flip-diagonal"
                                        loading="lazy" fetchpriority="low">
                                @endif
                            </div>
                        </div>
                    </x-bladewind.card>
                </div>


                {{-- Dati carta --}}
                <div class="min-w-0 flex-1">

                    <x-bladewind.card compact="true" has_shadow="false" radius="medium"
                        class="bg-white dark:bg-gray-800">
                        <x-bladewind.description-list striped="true" divided="true">

                            @if ($card->aspects->isNotEmpty())
                                <x-bladewind.description-list.item label="Aspetti"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    @foreach ($card->aspects as $aspect)
                                        <x-badge :color="$aspect->color" :textColor="$aspect->text_color">
                                            {{ $aspect->name }}
                                        </x-badge>
                                    @endforeach
                                </x-bladewind.description-list.item>
                            @endif

                            @if ($card->traits->isNotEmpty())
                                <x-bladewind.description-list.item label="Tratti"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    @foreach ($card->traits as $trait)
                                        <x-badge>
                                            {{ $trait->name }}
                                        </x-badge>
                                    @endforeach
                                </x-bladewind.description-list.item>
                            @endif

                            @if ($card->type)
                                <x-bladewind.description-list.item label="Tipo"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->type }}
                                </x-bladewind.description-list.item>
                            @endif

                            @if ($card->rarity)
                                <x-bladewind.description-list.item label="Rarità"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->rarity }}
                                </x-bladewind.description-list.item>
                            @endif

                            @if (filled($card->cost))
                                <x-bladewind.description-list.item label="Costo"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->cost }}
                                </x-bladewind.description-list.item>
                            @endif

                            @if (filled($card->health))
                                <x-bladewind.description-list.item label="Vita"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->health }}
                                </x-bladewind.description-list.item>
                            @endif

                            @if (filled($card->power))
                                <x-bladewind.description-list.item label="Potenza"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->power }}
                                </x-bladewind.description-list.item>
                            @endif

                            @if ($card->arena)
                                <x-bladewind.description-list.item label="Arena"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->arena }}
                                </x-bladewind.description-list.item>
                            @endif

                            @if ($card->artist)
                                <x-bladewind.description-list.item label="Artista"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->artist }}
                                </x-bladewind.description-list.item>
                            @endif

                            @if ($card->price?->avg7 !== null)
                                <x-bladewind.description-list.item label="Prezzo"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    <span class="font-semibold">{{ \App\Models\CardPrice::format($card->price->avg7) }}</span>
                                    · <a class="underline" target="_blank" rel="noopener"
                                        href="{{ \App\Models\CardPrice::productUrl($card->price->product_id) }}">vedi su Cardmarket</a>
                                    @if ($card->price->match_status === 'guess')
                                        <span class="block text-xs text-amber-700 dark:text-amber-400">Abbinamento dedotto: controlla che il prodotto sia questa versione.</span>
                                    @endif
                                </x-bladewind.description-list.item>
                            @endif

                            @if ($card->release_date)
                                <x-bladewind.description-list.item label="Data di Uscita"
                                    class="text-gray-800 dark:text-gray-200 bg-transparent">
                                    {{ $card->release_date->format('d/m/Y') }}
                                </x-bladewind.description-list.item>
                            @endif

                        </x-bladewind.description-list>
                        @if ($card->price?->avg7 !== null)
                            <x-price-source class="mt-2" />
                        @endif
                    </x-bladewind.card>

                </div>

            </div>


            {{-- Abilità / descrizione --}}
            <div class="px-5 pb-5 card-ability">

                <x-bladewind.card title="Abilità" has_shadow="false" radius="medium"
                    class="bg-white dark:bg-gray-800 m-4">
                    <div class="prose max-w-none text-gray-800 dark:text-gray-200">
                        {!! $card->text !!}
                    </div>
                </x-bladewind.card>

                @isset($card->deploy_text)
                    <x-bladewind.card title="Abilità Da Schierato" has_shadow="false" radius="medium"
                        class="bg-white dark:bg-gray-800 m-4">
                        <div class="prose max-w-none text-gray-800 dark:text-gray-200">
                            {!! $card->deploy_text !!}
                        </div>
                    </x-bladewind.card>
                @endisset

                @if ($wished !== null)
                    <x-bladewind.card title="Lista desideri" has_shadow="false" radius="medium"
                        class="bg-white dark:bg-gray-800 m-4">
                        <div class="flex flex-wrap items-center gap-3 text-sm text-gray-800 dark:text-gray-200">
                            @if ($wished === 0)
                                <button type="button" data-wish data-card="{{ $base->id }}" data-delta="1"
                                    class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">Aggiungi ai desideri</button>
                            @else
                                <span class="font-semibold">Desiderata ×{{ $wished }}</span>
                                <button type="button" data-wish data-card="{{ $base->id }}" data-delta="-1"
                                    class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:hover:bg-gray-700">−1</button>
                                <button type="button" data-wish data-card="{{ $base->id }}" data-delta="-{{ $wished }}"
                                    class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:hover:bg-gray-700">Togli</button>
                                <a class="underline" href="{{ route('wishlist.index') }}">Vai alla lista</a>
                            @endif
                        </div>
                    </x-bladewind.card>

                    <script>
                        document.addEventListener('click', async (event) => {
                            const button = event.target.closest('[data-wish]');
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
                                    body: JSON.stringify({ card_id: button.dataset.card, delta: parseInt(button.dataset.delta, 10) }),
                                });
                                if (!response.ok) throw new Error(response.status);
                                window.location.reload();
                            } catch (e) {
                                button.disabled = false;
                                alert('Salvataggio non riuscito, riprova.');
                            }
                        });
                    </script>
                @endif

                <x-bladewind.card title="Usata nei mazzi ({{ $decksCount }})" has_shadow="false" radius="medium"
                    class="bg-white dark:bg-gray-800 m-4">
                    @if ($decks->isEmpty())
                        <p class="text-gray-500 dark:text-gray-400">Nessun mazzo usa questa carta.</p>
                    @else
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($decks as $deck)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm text-gray-800 dark:text-gray-200">
                                    <div class="min-w-0">
                                        <a class="break-words font-medium hover:underline"
                                            href="{{ route('decks.show', [$deck->user->name, $deck->name]) }}">{{ $deck->name }}</a>
                                        <span class="text-gray-500 dark:text-gray-400">
                                            · {{ $deck->user->name }} · {{ $deck->format->label() }}
                                            @if ($deck->leaders->isNotEmpty())
                                                · {{ $deck->leaders->pluck('name')->join(' + ') }}
                                            @endif
                                        </span>
                                    </div>
                                    <span class="font-semibold">×{{ $deck->copies }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if ($decksCount > $decksLimit)
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">…e altri {{ $decksCount - $decksLimit }}</p>
                        @endif
                    @endif
                </x-bladewind.card>

                @if ($versions->isNotEmpty())
                    <x-bladewind.card title="Altre versioni" has_shadow="false" radius="medium"
                        class="bg-white dark:bg-gray-800 m-4">
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                            @foreach ($versions as $version)
                                <a href="{{ route('cards.show', [$version->expansion, $version->number]) }}"
                                    class="block rounded-lg text-center text-sm text-gray-800 hover:opacity-80 focus:outline-2 focus:outline-offset-2 dark:text-gray-200">
                                    <figure>
                                        @if ($version->front_art_path)
                                            <img src="{{ \App\Services\CardThumbnails::url($version->front_art_path) }}"
                                                alt="{{ $version->name }} ({{ $version->variant_type ?? 'versione base' }})"
                                                class="mx-auto block h-auto w-full rounded-lg" loading="lazy">
                                        @else
                                            <div
                                                class="flex aspect-[5/7] w-full items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                                                Immagine non disponibile
                                            </div>
                                        @endif
                                        <figcaption class="mt-1">
                                            <span class="font-medium">{{ $version->id === $base->id ? 'Versione base' : ($version->variant_type ?? 'Variante') }}</span><br>
                                            <span
                                                class="text-xs text-gray-500 dark:text-gray-400">{{ $version->expansion }}-{{ $version->number }}</span>
                                            @if ($version->price?->avg7 !== null)
                                                <br><span>{{ \App\Models\CardPrice::format($version->price->avg7) }}</span>
                                            @endif
                                        </figcaption>
                                    </figure>
                                </a>
                            @endforeach
                        </div>
                    </x-bladewind.card>
                @endif

            </div>

        </x-bladewind.card>

    </div>

</x-app-layout>
