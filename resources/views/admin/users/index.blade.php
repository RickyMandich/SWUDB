<x-app-layout title="Gestione utenti">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Gestione utenti</h2>
            <a href="{{ route('admin.users.create') }}">
                <x-primary-button type="button">Nuovo utente</x-primary-button>
            </a>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-4 px-4 py-6 sm:px-6 lg:px-8">
        <x-flash-message />

        {{-- Ricerca e filtro per ruolo: GET, così restano nell'indirizzo e nella paginazione --}}
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
            <x-text-input type="search" name="q" :value="$search" placeholder="Nome o email" aria-label="Cerca per nome o email"
                class="min-w-48 flex-1" />
            <x-select-input name="ruolo" aria-label="Filtra per ruolo">
                <option value="">Tutti i ruoli</option>
                @foreach ($roles as $roleName)
                    <option value="{{ $roleName }}" @selected($role === $roleName)>{{ $roleName }}</option>
                @endforeach
            </x-select-input>
            <x-secondary-button type="submit">Cerca</x-secondary-button>
        </form>

        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $users->total() }} utenti</p>

        @if ($users->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">Nessun utente trovato.</p>
        @else
            <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-800">
                @foreach ($users as $user)
                    <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-800 dark:text-gray-100">
                                {{ $user->name }}
                                @if ($user->is(auth()->user()))
                                    <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(tu)</span>
                                @endif
                            </p>
                            <p class="break-all text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ($user->roles as $userRole)
                                    <x-badge color="#4f46e5">{{ $userRole->name }}</x-badge>
                                @endforeach
                                @if ($user->hasVerifiedEmail())
                                    <x-badge color="#16a34a">email verificata</x-badge>
                                @else
                                    <x-badge color="#d97706">email da verificare</x-badge>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs text-gray-500 dark:text-gray-400">dal {{ $user->created_at?->format('d/m/Y') }}</span>
                            <a href="{{ route('admin.users.edit', $user) }}">
                                <x-secondary-button type="button">Gestisci</x-secondary-button>
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        {{ $users->links() }}
    </div>
</x-app-layout>
