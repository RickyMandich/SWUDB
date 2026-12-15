@php
    $box = 'rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800';
    $title = 'font-semibold text-gray-800 dark:text-gray-100';
    $hint = 'text-sm text-gray-500 dark:text-gray-400';
    $checkbox = 'mt-0.5 rounded-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-indigo-600 shadow-xs focus:ring-indigo-500';
@endphp
<x-app-layout title="Modifica utente">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">{{ $user->name }}</h2>
            <a href="{{ route('admin.users.index') }}">
                <x-secondary-button type="button">Tutti gli utenti</x-secondary-button>
            </a>
        </div>
    </x-slot>

    <div class="max-w-2xl mx-auto space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        <x-flash-message />

        {{-- Cosa ha l'utente --}}
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($stats as $label => $value)
                <div class="{{ $box }}">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="text-2xl font-semibold text-gray-800 dark:text-gray-100">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        {{-- Dati --}}
        <form method="POST" action="{{ route('admin.users.details', $user) }}" class="{{ $box }} space-y-4">
            @csrf
            @method('PATCH')
            <h3 class="{{ $title }}">Dati</h3>

            <div>
                <x-input-label for="name" value="Nome utente" />
                <x-text-input id="name" name="name" :value="old('name', $user->name)" required maxlength="255" class="mt-1 block w-full" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Cambiando il nome cambiano gli indirizzi dei suoi mazzi.</p>
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required maxlength="255" class="mt-1 block w-full" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Un indirizzo nuovo va verificato di nuovo.</p>
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <x-primary-button>Salva dati</x-primary-button>
        </form>

        {{-- Accesso --}}
        <section class="{{ $box }} space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="{{ $title }}">Accesso</h3>
                @if ($user->hasVerifiedEmail())
                    <x-badge color="#16a34a">email verificata il {{ $user->email_verified_at->format('d/m/Y') }}</x-badge>
                @else
                    <x-badge color="#d97706">email da verificare</x-badge>
                @endif
            </div>
            <p class="{{ $hint }}">La password la sceglie l'utente dal link che riceve.</p>

            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.users.password-reset', $user) }}">
                    @csrf
                    <x-secondary-button type="submit">Invia reset password</x-secondary-button>
                </form>

                @unless ($user->hasVerifiedEmail())
                    <form method="POST" action="{{ route('admin.users.verification.send', $user) }}">
                        @csrf
                        <x-secondary-button type="submit">Reinvia verifica</x-secondary-button>
                    </form>
                    <form method="POST" action="{{ route('admin.users.verification.mark', $user) }}">
                        @csrf
                        @method('PATCH')
                        <x-secondary-button type="submit">Segna come verificata</x-secondary-button>
                    </form>
                @endunless
            </div>
        </section>

        {{-- Ruoli e permessi --}}
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="{{ $box }} space-y-4">
            @csrf
            @method('PUT')
            <h3 class="{{ $title }}">Ruoli e permessi</h3>
            <x-input-error :messages="$errors->get('roles')" class="mt-2" />

            <fieldset>
                <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Ruoli</legend>
                @foreach ($roles as $role)
                    <label class="mt-2 flex items-start gap-2 text-sm text-gray-800 dark:text-gray-200">
                        <input type="checkbox" name="roles[]" value="{{ $role->name }}" class="{{ $checkbox }}"
                            @checked($user->hasRole($role->name))>
                        {{ $role->name }}
                    </label>
                @endforeach
            </fieldset>

            <fieldset>
                <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Permessi diretti (in più rispetto ai ruoli)</legend>
                <div class="grid gap-x-4 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label class="mt-2 flex items-start gap-2 text-sm text-gray-800 dark:text-gray-200">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="{{ $checkbox }}"
                                @checked($user->hasDirectPermission($permission->name))>
                            <span>
                                {{ $permissionLabels[$permission->name] ?? $permission->name }}
                                <span class="block text-xs text-gray-500 dark:text-gray-400">
                                    {{ $permission->name }}@if (in_array($permission->name, $viaRoles, true)) · già dato dal ruolo @endif
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('permissions')" class="mt-2" />
            </fieldset>

            <x-primary-button>Salva ruoli e permessi</x-primary-button>
        </form>

        {{-- Eliminazione: non su se stessi (c'è la pagina del profilo) --}}
        @unless ($isSelf)
            <section class="rounded-lg border border-red-300 bg-white p-4 dark:border-red-800 dark:bg-gray-800">
                <h3 class="{{ $title }}">Elimina utente</h3>
                <p class="{{ $hint }} mt-1">Si cancellano anche mazzi, collezione, proxy e prestiti. Non si può annullare.</p>
                <x-input-error :messages="$errors->get('delete')" class="mt-2" />
                <x-danger-button type="button" class="mt-3" x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'confirm-user-removal')">
                    Elimina
                </x-danger-button>
            </section>

            <x-modal name="confirm-user-removal" focusable>
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="p-6">
                    @csrf
                    @method('DELETE')
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Eliminare {{ $user->name }}?</h2>
                    <p class="{{ $hint }} mt-1">{{ $user->email }} · {{ $stats['Mazzi'] }} mazzi, {{ $stats['Carte in collezione'] }} carte in collezione.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Annulla</x-secondary-button>
                        <x-danger-button>Elimina definitivamente</x-danger-button>
                    </div>
                </form>
            </x-modal>
        @endunless
    </div>
</x-app-layout>
