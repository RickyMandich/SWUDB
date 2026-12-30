<article
    class="flex h-full flex-col rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3 shadow-xs transition hover:shadow-md">
    <a href="{{ route('cards.show', [
        'expansion' => $card->expansion,
        'number' => $card->number,
    ]) }}"
        class="block flex-1">
        <div class="grid grid-cols-2 gap-4">
            {{-- Immagine --}}
            <div>
                @if ($card->front_art_path)
                    <img src="{{ \App\Services\CardThumbnails::url($card->front_art_path) }}" alt="Immagine di {{ $card->snippet }}"
                        class="w-full rounded-lg" loading="lazy">
                @else
                    <div
                        class="flex aspect-[5/7] w-full items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-700 text-xs text-gray-500 dark:text-gray-400">
                        Immagine non disponibile
                    </div>
                @endif
            </div>

            {{-- Informazioni --}}
            <div class="min-w-0">
                <h5 class="mb-2 text-lg font-semibold leading-tight text-gray-900 dark:text-gray-100">
                    {{ $card->snippet }}
                </h5>

                {{-- Tratti --}}
                @if ($card->traits->isNotEmpty())
                    <div class="mb-2 text-sm text-gray-600 dark:text-gray-400">
                        @foreach ($card->traits as $trait)
                            <span class="mr-1 font-semibold">
                                {{ $trait->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                {{-- Aspetti --}}
                @if ($card->aspects->isNotEmpty())
                    <div class="mb-2 flex flex-wrap gap-1">
                        @foreach ($card->aspects as $aspect)
                            <x-badge :color="$aspect->color" :textColor="$aspect->text_color">
                                {{ $aspect->name }}
                            </x-badge>
                        @endforeach
                    </div>
                @endif

                {{-- Costo --}}
                <div class="mb-1 flex items-center text-yellow-600 dark:text-yellow-300">
                    <span class="w-9/12">
                        costo:
                    </span>

                    <span class="w-3/12 text-center font-semibold">
                        {{ $card->cost ?? '-' }}
                    </span>
                </div>

                {{-- Potenza --}}
                <div class="mb-1 flex items-center text-red-600 dark:text-red-400">
                    <span class="w-9/12">
                        potenza:
                    </span>

                    <span class="w-3/12 text-center font-semibold">
                        {{ $card->power ?? '-' }}
                    </span>
                </div>

                {{-- Vita --}}
                <div class="mb-1 flex items-center text-blue-600 dark:text-blue-400">
                    <span class="w-9/12">
                        vita:
                    </span>

                    <span class="w-3/12 text-center font-semibold">
                        {{ $card->health ?? '-' }}
                    </span>
                </div>

                {{-- Rarità --}}
                <div class="mt-2 text-center">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">
                        {{ $card->rarity }}
                    </span>
                </div>

                {{-- Prezzo, solo nelle pagine che lo caricano --}}
                @if ($card->relationLoaded('price') && $card->price?->avg7 !== null)
                    <div class="mt-1 text-center text-sm text-gray-600 dark:text-gray-400" title="Media vendite 7 giorni Cardmarket{{ $card->price->match_status === 'guess' ? ', abbinamento dedotto' : '' }}">
                        {{ \App\Models\CardPrice::format($card->price->avg7) }}
                    </div>
                @endif
            </div>
        </div>
    </a>

    {{-- Contenuto extra opzionale (es. pulsanti collezione): fuori dal link e a tutta larghezza, così non si sovrappone alle altre carte né fa navigare al click --}}
    @if ($slot->isNotEmpty())
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</article>
