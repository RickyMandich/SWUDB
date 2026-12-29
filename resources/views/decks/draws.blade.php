@php
    // percentuale con una cifra decimale e la virgola
    $pct = fn(float $chance): string => number_format($chance * 100, 1, ',', '') . '%';
@endphp
<x-app-layout :title="'Probabilità di pescata · ' . $deck->name"
    :description="'Probabilità di pescare le carte del mazzo ' . $deck->name . ' nella mano iniziale e nei primi turni.'">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Probabilità di pescata <span class="text-sm text-gray-500 dark:text-gray-400">{{ $deck->name }} v{{ $deck->version }} ·
                    {{ $deck->user->name }}</span>
            </h2>
            <a href="{{ route('decks.show', [$deck->user->name, $deck->name, $deck->version]) }}">
                <x-secondary-button type="button">Torna al mazzo</x-secondary-button>
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-card-order-toggle :order="$order" />
            {{-- Ipotesi del calcolo: dichiarate in chiaro e modificabili --}}
            <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                <h3 class="mb-2 font-semibold text-gray-800 dark:text-gray-100">Ipotesi</h3>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Mazzo di <strong>{{ $size }}</strong> carte (leader e base esclusi), mano iniziale di
                    <strong>{{ $hand }}</strong>, <strong>{{ $perTurn }}</strong> carte pescate a ogni turno dopo il primo.
                    Il mulligan non è calcolato. Il calcolo è esatto (distribuzione ipergeometrica, si pesca senza reinserire),
                    non una simulazione.
                </p>
                <form method="GET" class="mt-3 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="mano" value="Mano iniziale (1–10)" />
                        <x-text-input id="mano" name="mano" type="number" min="1" max="10" class="mt-1 w-28"
                            :value="$hand" />
                        <x-input-error :messages="$errors->get('mano')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="pesca" value="Carte per turno (0–5)" />
                        <x-text-input id="pesca" name="pesca" type="number" min="0" max="5" class="mt-1 w-28"
                            :value="$perTurn" />
                        <x-input-error :messages="$errors->get('pesca')" class="mt-1" />
                    </div>
                    <x-primary-button>Ricalcola</x-primary-button>
                </form>
            </x-bladewind.card>

            @if ($size < 10)
                <x-bladewind.alert type="warning">
                    Mazzo troppo piccolo per un calcolo utile ({{ $size }} carte).
                </x-bladewind.alert>
            @endif

            @if ($rows->isNotEmpty())
                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <h3 class="mb-2 font-semibold text-gray-800 dark:text-gray-100">Riepilogo della mano iniziale</h3>
                    <ul class="space-y-1 text-sm text-gray-800 dark:text-gray-200">
                        @foreach ($summary as $line)
                            <li class="flex justify-between gap-4">
                                <span>{{ $line['label'] }}</span>
                                <span class="font-semibold">{{ $pct($line['chance']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <h4 class="mb-1 mt-4 text-sm font-semibold text-gray-800 dark:text-gray-100">Carte attese in mano, per tipo</h4>
                    <ul class="space-y-1 text-sm text-gray-800 dark:text-gray-200">
                        @foreach ($expectedByType as $type => $expected)
                            <li class="flex justify-between gap-4">
                                <span>{{ $type }}</span>
                                <span class="font-semibold">{{ number_format($expected, 2, ',', '') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-bladewind.card>

                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <h3 class="mb-2 font-semibold text-gray-800 dark:text-gray-100">Probabilità di avere almeno una copia</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-800 dark:text-gray-200">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="py-2 pr-4">Carta</th>
                                    <th class="py-2 pr-4 text-right">Copie</th>
                                    @foreach ($turns as $turn)
                                        <th class="py-2 pr-4 text-right">{{ $turn === 1 ? 'Mano iniziale' : 'Turno ' . $turn }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="py-2 pr-4">
                                            <a class="hover:underline"
                                                href="{{ route('cards.show', [$row['card']->expansion, $row['card']->number]) }}">{{ $row['card']->name }}</a>
                                            @if ($row['card']->title)
                                                <span class="text-gray-500 dark:text-gray-400">· {{ $row['card']->title }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2 pr-4 text-right">×{{ $row['copies'] }}</td>
                                        @foreach ($turns as $turn)
                                            <td class="py-2 pr-4 text-right">{{ $pct($row['chances'][$turn]) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-bladewind.card>
            @endif
        </div>
    </div>
</x-app-layout>
