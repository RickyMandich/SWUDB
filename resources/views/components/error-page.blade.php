{{-- Contenuto di una pagina di errore (piano 47). --}}
@props(['code', 'title', 'message'])
<div class="mx-auto max-w-xl px-4 py-16 text-center">
    <p class="text-6xl font-bold text-gray-400 dark:text-gray-600">{{ $code }}</p>
    <h1 class="mt-4 text-2xl font-semibold text-gray-800 dark:text-gray-100">{{ $title }}</h1>
    <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $message }}</p>
    <a href="{{ url('/carte') }}" class="mt-6 inline-block underline text-gray-800 dark:text-gray-200">Torna al catalogo</a>
</div>
