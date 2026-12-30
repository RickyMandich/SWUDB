<x-app-layout title="I miei token">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">I miei token</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Le immagini che carichi qui le vedi solo tu dal sito e puoi aggiungerle al PDF delle proxy, dalla pagina delle carte di un mazzo.
            </p>

            <form method="POST" action="{{ route('tokens.store') }}" enctype="multipart/form-data"
                class="space-y-4 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                @csrf
                <div>
                    <x-input-label for="name" value="Nome" />
                    <x-text-input id="name" name="name" type="text" maxlength="60" required class="mt-1 block w-full" :value="old('name')" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="image" value="Immagine" />
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required
                        class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-200">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Proporzioni di una carta (63×88), in verticale o in orizzontale; per la stampa migliore 744×1039 pixel.
                        JPG, PNG o WebP, al massimo 5 MB e 3000 pixel per lato.
                    </p>
                    <x-input-error :messages="$errors->get('image')" class="mt-2" />
                </div>
                <x-primary-button>Aggiungi token</x-primary-button>
            </form>

            @if ($tokens->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">Non hai ancora caricato nessun token.</p>
            @else
                <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($tokens as $token)
                        <li class="flex flex-col gap-2 rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                            <img src="{{ $token->imageUrl() }}" alt="{{ $token->name }}" loading="lazy" class="h-48 w-full object-contain">
                            <span class="truncate text-sm text-gray-800 dark:text-gray-100">{{ $token->name }}</span>
                            <form method="POST" action="{{ route('tokens.destroy', $token) }}"
                                onsubmit="return confirm('Eliminare questo token?')">
                                @csrf
                                @method('DELETE')
                                <x-danger-button>Elimina</x-danger-button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-layout>
