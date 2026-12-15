<x-app-layout title="Mazzi" description="Mazzi di Star Wars: Unlimited condivisi dagli utenti: leader, base, formato e carte.">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Mazzi</h2>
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
                        <li class="text-gray-500 dark:text-gray-400">Nessun mazzo.</li>
                    @endforelse
                </ul>
            </x-bladewind.card>

            {{ $decks->links() }}
        </div>
    </div>
</x-app-layout>
