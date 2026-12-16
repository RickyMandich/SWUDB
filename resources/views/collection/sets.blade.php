<x-app-layout title="Completamento dei set" description="Quante carte di ogni set hai nella collezione.">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Completamento dei set</h2>
            <a href="{{ route('collection.index') }}"><x-secondary-button type="button">Torna alla collezione</x-secondary-button></a>
        </div>
    </x-slot>

    @php
        $pct = fn(float $value): string => number_format($value, 1, ',', '') . '%';
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-4 px-4 sm:px-6 lg:px-8">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Si contano le carte originali di ogni set: averne una qualunque versione (normale, Hyperspace, Showcase...) vale
                come averla, e due versioni della stessa carta contano una volta. Le carte promo non entrano nel totale.
            </p>

            {{-- Riepilogo complessivo --}}
            <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                <div class="flex flex-wrap items-baseline justify-between gap-2 text-gray-800 dark:text-gray-100">
                    <h3 class="font-semibold">Complessivo</h3>
                    <span><strong>{{ $owned }}</strong> su {{ $total }} · {{ $pct($percent) }}</span>
                </div>
                <div class="mt-2 h-3 w-full overflow-hidden rounded bg-gray-200 dark:bg-gray-700">
                    <div class="h-3 rounded bg-indigo-500" style="width: {{ min(100, $percent) }}%"></div>
                </div>
            </x-bladewind.card>

            @forelse ($sets as $row)
                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 text-gray-800 dark:text-gray-100">
                        <h3 class="font-semibold">{{ $row['set'] }}</h3>
                        <span><strong>{{ $row['owned'] }}</strong> su {{ $row['total'] }} · {{ $pct($row['percent']) }}</span>
                    </div>
                    <div class="mt-2 h-3 w-full overflow-hidden rounded bg-gray-200 dark:bg-gray-700">
                        <div class="h-3 rounded bg-green-500" style="width: {{ min(100, $row['percent']) }}%"></div>
                    </div>
                    @if ($row['missing'] > 0)
                        <a class="mt-2 inline-block text-sm text-gray-700 underline dark:text-gray-200"
                            href="{{ route('collection.index', ['espansioni' => [$row['set']], 'stato' => 'mancanti']) }}">Vedi le mancanti
                            ({{ $row['missing'] }})</a>
                    @else
                        <p class="mt-2 text-sm text-green-700 dark:text-green-400">Set completo.</p>
                    @endif
                </x-bladewind.card>
            @empty
                <p class="text-gray-800 dark:text-gray-200">Non ci sono ancora set con carte.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
