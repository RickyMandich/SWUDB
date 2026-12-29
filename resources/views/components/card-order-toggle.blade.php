{{-- Ordine delle liste di carte: due link GET, la scelta resta in sessione. Cambiando ordine si torna alla prima pagina. --}}
@props(['order'])

<nav aria-label="Ordine delle carte"
    {{ $attributes->merge(['class' => 'inline-flex overflow-hidden rounded-md border border-gray-200 dark:border-gray-700']) }}>
    @foreach (\App\Enums\CardOrder::cases() as $case)
        <a href="{{ request()->fullUrlWithQuery([\App\Enums\CardOrder::PARAMETER => $case->value, 'page' => null]) }}"
            @if ($order === $case) aria-current="true" @endif
            class="px-3 py-1.5 text-xs font-medium transition-colors {{ $order === $case ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }} {{ $loop->first ? '' : 'border-l border-gray-200 dark:border-gray-700' }}">
            {{ $case->label() }}
        </a>
    @endforeach
</nav>
