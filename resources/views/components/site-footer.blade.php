{{-- Footer del sito (piano 44): disclaimer fan made, pagine legali e versione. --}}
<footer {{ $attributes->merge(['class' => 'border-t border-gray-200 bg-white px-4 py-6 text-center text-xs text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400']) }}>
    <div class="mx-auto max-w-4xl space-y-3">
        <p>
            {{ config('app.name') }} è un sito <strong>fan made</strong>, gratuito e senza scopo di lucro: non è affiliato, approvato
            né sponsorizzato da Fantasy Flight Games, Atomic Mass Games, Lucasfilm o Disney e non ha alcun legame con gli autori di
            <em>Star Wars: Unlimited</em>. Nomi, immagini e marchi appartengono ai rispettivi proprietari.
        </p>
        <nav class="flex flex-wrap justify-center gap-x-4 gap-y-1" aria-label="Informazioni legali">
            <a href="{{ route('legal.privacy') }}" class="underline hover:text-gray-900 dark:hover:text-gray-100">Privacy policy</a>
            <a href="{{ route('legal.cookie') }}" class="underline hover:text-gray-900 dark:hover:text-gray-100">Cookie policy</a>
            <a href="{{ route('legal.notes') }}" class="underline hover:text-gray-900 dark:hover:text-gray-100">Note legali</a>
        </nav>
        <p class="text-gray-500 dark:text-gray-500">Versione {{ config('app.version') }}</p>
    </div>
</footer>
