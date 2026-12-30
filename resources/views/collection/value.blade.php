@php($euro = fn (?float $value) => \App\Models\CardPrice::format($value))
<x-app-layout title="Valore della collezione">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Quanto vale la mia collezione</h2>
            <a href="{{ route('collection.index') }}"><x-secondary-button type="button">La mia collezione</x-secondary-button></a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-6 text-gray-800 dark:text-gray-100">
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach (['Valore stimato' => $euro($total), 'Copie con prezzo' => "{$priced} di {$copies}", 'Copie senza prezzo' => $unpriced] as $label => $figure)
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="text-2xl font-semibold">{{ $figure }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Ogni copia vale il prezzo della sua versione esatta. Le copie senza prezzo non sono nel totale.
        </p>
        <x-price-source />

        @if ($top->isEmpty())
            <p>Non c'è ancora nessuna carta con un prezzo nella tua collezione.</p>
        @else
            <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                <h3 class="mb-2 font-semibold">Le carte più costose</h3>
                <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($top as $row)
                        <x-deck-card-row :card="$row['card']" :quantity="$row['quantity']">
                            <x-slot:price>
                                {{ $row['card']->variant_type ?? 'Originale' }}@if ($row['guess']) · dedotto @endif
                                · {{ $euro($row['price']) }}@if ($row['quantity'] > 1) l'una @endif
                                @if ($row['quantity'] > 1) · <strong class="text-sm text-gray-800 dark:text-gray-100">{{ $euro($row['value']) }}</strong>@endif
                            </x-slot:price>
                        </x-deck-card-row>
                    @endforeach
                </ul>
            </section>

            <div class="grid gap-6 md:grid-cols-2">
                @foreach (['Per espansione' => $expansions, 'Per rarità' => $rarities] as $heading => $groups)
                    <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                        <h3 class="mb-2 font-semibold">{{ $heading }}</h3>
                        <table class="w-full text-sm">
                            <thead class="text-left text-xs text-gray-500 dark:text-gray-400">
                                <tr><th class="py-1"></th><th class="py-1 text-right">Copie</th><th class="py-1 text-right">Valore</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($groups as $name => $group)
                                    <tr><td class="py-1">{{ $name }}</td><td class="py-1 text-right">{{ $group['copies'] }}</td><td class="py-1 text-right">{{ $euro($group['value']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
