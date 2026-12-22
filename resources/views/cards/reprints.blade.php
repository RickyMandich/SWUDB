<x-app-layout title="Ristampe" description="Le carte di Star Wars: Unlimited che compaiono in più di un set.">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Ristampe</h2>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-4 px-4 py-6">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            Per ogni set base, le carte che compaiono anche in altri set, promo comprese. Il riquadro "anche in" porta alla
            stampa di quel set.
        </p>

        <form method="GET" action="{{ route('reprints.index') }}" class="flex flex-wrap items-center gap-3">
            <label for="set" class="text-sm text-gray-700 dark:text-gray-200">Set</label>
            <x-select-input id="set" name="set">
                <option value="">Tutti i set</option>
                @foreach ($sets as $set)
                    <option value="{{ $set }}" @selected($selected === $set)>{{ $set }}</option>
                @endforeach
            </x-select-input>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                <input type="checkbox" name="solo_base" value="1" @checked($baseOnly)
                    class="rounded-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                Solo tra set base (senza promo)
            </label>
            <x-primary-button>Filtra</x-primary-button>
        </form>

        @forelse ($sections as $set => $entries)
            {{-- aperto solo il primo (o quello scelto): le immagini degli altri si caricano quando si aprono --}}
            <details @if ($loop->first) open @endif
                class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <summary class="cursor-pointer font-semibold text-gray-800 dark:text-gray-100">
                    {{ $set }} · {{ $entries->count() }} {{ $entries->count() === 1 ? 'carta' : 'carte' }}
                </summary>

                <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($entries as $entry)
                        @php $card = $entry['card']; @endphp
                        <li class="flex gap-3 rounded-md border border-gray-200 p-2 dark:border-gray-700">
                            <a href="{{ route('cards.show', [$card->expansion, $card->number]) }}" class="w-20 shrink-0">
                                @if ($card->front_art_path)
                                    <img src="{{ Storage::url($card->front_art_path) }}" alt="Immagine di {{ $card->name }}"
                                        class="w-full rounded-sm" loading="lazy">
                                @endif
                            </a>
                            <div class="min-w-0 space-y-1 text-sm text-gray-800 dark:text-gray-200">
                                <a href="{{ route('cards.show', [$card->expansion, $card->number]) }}"
                                    class="font-semibold underline">{{ $card->name }}@if ($card->title), {{ $card->title }}@endif</a>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $card->expansion }} {{ $card->number }} · {{ $card->type }}</p>
                                <p class="flex flex-wrap items-center gap-1 text-xs">
                                    anche in
                                    @foreach ($entry['others'] as $otherSet => $other)
                                        <a href="{{ route('cards.show', [$other->expansion, $other->number]) }}">
                                            <x-badge color="#4f46e5">{{ $otherSet }}</x-badge>
                                        </a>
                                    @endforeach
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </details>
        @empty
            <p class="text-center text-gray-800 dark:text-gray-200">Nessuna carta in comune con altri set.</p>
        @endforelse
    </div>
</x-app-layout>
