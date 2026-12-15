<x-app-layout title="Nuovo utente">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Nuovo utente</h2>
    </x-slot>

    <div class="max-w-2xl mx-auto px-4 py-6 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('admin.users.store') }}"
            class="space-y-4 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
            @csrf

            <p class="text-sm text-gray-500 dark:text-gray-400">
                L'utente riceve un'email con il link per scegliere la password.
            </p>

            <div>
                <x-input-label for="name" value="Nome utente" />
                <x-text-input id="name" name="name" :value="old('name')" required maxlength="255" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" name="email" type="email" :value="old('email')" required maxlength="255" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <fieldset>
                <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Ruoli</legend>
                @foreach ($roles as $role)
                    <label class="mt-1 flex items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                        <input type="checkbox" name="roles[]" value="{{ $role->name }}"
                            class="rounded-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-indigo-600 shadow-xs focus:ring-indigo-500"
                            @checked(in_array($role->name, old('roles', []), true))>
                        {{ $role->name }}
                    </label>
                @endforeach
                <x-input-error :messages="$errors->get('roles')" class="mt-2" />
            </fieldset>

            <div class="flex items-center gap-4">
                <x-primary-button>Crea e invita</x-primary-button>
                <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:underline dark:text-gray-400">Annulla</a>
            </div>
        </form>
    </div>
</x-app-layout>
