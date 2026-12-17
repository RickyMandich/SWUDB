<x-app-layout title="Mazzi" description="Mazzi di Star Wars: Unlimited condivisi dagli utenti: leader, base, formato e carte.">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Mazzi</h2>
            <a href="{{ route('decks.compare') }}"><x-secondary-button type="button">Confronta mazzi</x-secondary-button></a>
            @auth
                <a href="{{ route('decks.create') }}"><x-primary-button type="button">Nuovo mazzo</x-primary-button></a>
                <a href="{{ route('decks.import') }}"><x-secondary-button type="button">Importa
                        mazzo</x-secondary-button></a>
            @endauth
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            {{-- Ricerca nei mazzi: filtri GET, l'indirizzo si può salvare o condividere --}}
            <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                <form method="GET" action="{{ route('decks.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <x-input-label for="cerca" value="Nome del mazzo" />
                        <x-text-input id="cerca" name="cerca" type="text" class="mt-1 block w-full"
                            :value="$filters['cerca'] ?? ''" />
                    </div>
                    <div>
                        <x-input-label for="leader" value="Leader" />
                        <x-text-input id="leader" name="leader" type="text" class="mt-1 block w-full"
                            placeholder="Nome o titolo" :value="$filters['leader'] ?? ''" />
                    </div>
                    <div>
                        <x-input-label for="formato" value="Formato" />
                        <select id="formato" name="formato"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            <option value="">Tutti</option>
                            @foreach (\App\Enums\DeckFormat::cases() as $format)
                                <option value="{{ $format->value }}" @selected(($filters['formato'] ?? '') === $format->value)>
                                    {{ $format->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="tag" value="Tag" />
                        <select id="tag" name="tag"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            <option value="">Tutti</option>
                            @foreach ($tags as $tag)
                                <option value="{{ $tag->id }}" @selected((string) ($filters['tag'] ?? '') === (string) $tag->id)>{{ $tag->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @auth
                        <div class="flex items-end">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="checkbox" name="miei" value="1" @checked(! empty($filters['miei']))
                                    class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                                Solo i miei mazzi
                            </label>
                        </div>
                    @endauth
                    <div class="flex items-end gap-3 sm:col-span-2 lg:col-span-4">
                        <x-primary-button>Cerca</x-primary-button>
                        <a href="{{ route('decks.index') }}"
                            class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">Azzera</a>
                    </div>
                </form>
            </x-bladewind.card>

            <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                {{-- Elenco a schede invece di una tabella: su schermi stretti va a capo senza uscire dalla pagina --}}
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($decks as $deck)
                        <li class="flex flex-wrap items-center gap-4 py-4 first:pt-0 last:pb-0">
                            <x-deck-cover :deck="$deck" />

                            <div class="min-w-0 flex-1 basis-40">
                                <a class="break-words font-medium text-gray-800 hover:underline dark:text-gray-100"
                                    href="{{ route('decks.show', [$deck->user->name, $deck->name]) }}">{{ $deck->name }}</a>
                                <x-badge :textColor="'#000000'" class="ml-2">
                                    {{ $deck->is_public ? 'pubblico' : 'privato' }}
                                </x-badge>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $deck->format->label() }} · {{ $deck->user->name }} · v{{ $deck->version }}
                                </p>
                                @if ($deck->tags->isNotEmpty())
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($deck->tags as $tag)
                                            <x-badge :color="'#e5e7eb'" :textColor="'#374151'">{{ $tag->name }}</x-badge>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="flex w-full flex-wrap items-center gap-2 lg:w-auto">
                                <a href="{{ route('decks.show', [$deck->user->name, $deck->name]) }}">
                                    <x-secondary-button type="button">Vedi</x-secondary-button>
                                </a>
                                @auth
                                    @if (Auth::id() === $deck->user_id)
                                        <a href="{{ route('decks.edit', [$deck->user->name, $deck->name]) }}">
                                            <x-secondary-button type="button">Modifica</x-secondary-button>
                                        </a>
                                    @endif
                                    <form method="POST"
                                        action="{{ route('decks.copy', [$deck->user->name, $deck->name, $deck->version]) }}">
                                        @csrf
                                        <x-secondary-button type="submit">Copia</x-secondary-button>
                                    </form>
                                    <a href="{{ route('decks.gap', [$deck->user->name, $deck->name, $deck->version]) }}">
                                        <x-secondary-button type="button">Carte mancanti</x-secondary-button>
                                    </a>
                                @endauth
                            </div>
                        </li>
                    @empty
                        <li class="text-gray-500 dark:text-gray-400">
                            {{ $hasFilters ? 'Nessun mazzo corrisponde ai filtri.' : 'Nessun mazzo.' }}</li>
                    @endforelse
                </ul>
            </x-bladewind.card>

            {{ $decks->links() }}
        </div>
    </div>
</x-app-layout>
