@php
    $label = fn($deck) => $deck->user->name . ' · ' . $deck->name . ' v' . $deck->version;
    $cardLink = fn($card) => route('cards.show', [$card->expansion, $card->number]);
@endphp
<x-app-layout title="Confronto tra mazzi"
    description="Confronto affiancato tra due mazzi o tra due versioni dello stesso mazzo: carte in comune, differenze e curve dei costi.">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Confronto tra mazzi</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                <form method="GET" action="{{ route('decks.compare') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach (['a' => ['Mazzo A', $a], 'b' => ['Mazzo B', $b]] as $name => [$title, $selected])
                        <div>
                            <x-input-label for="{{ $name }}" :value="$title" />
                            <select id="{{ $name }}" name="{{ $name }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                <option value="">Scegli un mazzo</option>
                                @foreach ($options as $option)
                                    <option value="{{ $option->id }}" @selected($selected?->id === $option->id)>
                                        {{ $label($option) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <x-primary-button>Confronta</x-primary-button>
                    </div>
                </form>
            </x-bladewind.card>

            @if ($comparison)
                @php
                    $c = $comparison;
                    $maxBar = max(1, max($c['curveA']), max($c['curveB']));
                @endphp

                {{-- Riepilogo --}}
                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <h3 class="mb-3 font-semibold text-gray-800 dark:text-gray-100">Riepilogo</h3>
                    <dl class="grid grid-cols-2 gap-4 text-sm text-gray-800 dark:text-gray-200 sm:grid-cols-4">
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Somiglianza</dt>
                            <dd class="text-2xl font-semibold">{{ number_format($c['similarity'], 1, ',', '') }}%</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Carte in comune</dt>
                            <dd class="text-2xl font-semibold">{{ $c['sharedCopies'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Solo in A ({{ $c['sizeA'] }} carte)</dt>
                            <dd class="text-2xl font-semibold">{{ count($c['onlyA']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">Solo in B ({{ $c['sizeB'] }} carte)</dt>
                            <dd class="text-2xl font-semibold">{{ count($c['onlyB']) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 grid grid-cols-1 gap-4 text-sm text-gray-800 dark:text-gray-200 sm:grid-cols-2">
                        @foreach (['A' => [$a, $c['leadersA'], $c['baseA']], 'B' => [$b, $c['leadersB'], $c['baseB']]] as $side => [$deck, $leaders, $base])
                            <div>
                                <p class="font-medium">
                                    <a class="hover:underline"
                                        href="{{ route('decks.show', [$deck->user->name, $deck->name, $deck->version]) }}">{{ $label($deck) }}</a>
                                </p>
                                <p class="text-gray-500 dark:text-gray-400">
                                    Leader: {{ $leaders->isEmpty() ? 'nessuno' : $leaders->pluck('name')->join(' + ') }}
                                    · Base: {{ $base?->name ?? 'nessuna' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </x-bladewind.card>

                {{-- Solo in A, solo in B --}}
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    @foreach (['Solo in A' => $c['onlyA'], 'Solo in B' => $c['onlyB']] as $title => $rows)
                        <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                            <h3 class="mb-2 font-semibold text-gray-800 dark:text-gray-100">{{ $title }}</h3>
                            @forelse ($rows as $row)
                                <div class="flex justify-between gap-4 py-1 text-sm text-gray-800 dark:text-gray-200">
                                    <a class="hover:underline" href="{{ $cardLink($row['card']) }}">{{ $row['card']->name }}
                                        @if ($row['card']->title)
                                            <span class="text-gray-500 dark:text-gray-400">· {{ $row['card']->title }}</span>
                                        @endif
                                    </a>
                                    <span class="font-semibold">×{{ $row['quantity'] }}</span>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500 dark:text-gray-400">Nessuna carta.</p>
                            @endforelse
                        </x-bladewind.card>
                    @endforeach
                </div>

                {{-- Quantità diverse --}}
                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <h3 class="mb-2 font-semibold text-gray-800 dark:text-gray-100">Quantità diverse</h3>
                    @forelse ($c['changed'] as $row)
                        <div class="flex justify-between gap-4 py-1 text-sm text-gray-800 dark:text-gray-200">
                            <a class="hover:underline" href="{{ $cardLink($row['card']) }}">{{ $row['card']->name }}</a>
                            <span class="font-semibold">A ×{{ $row['a'] }} · B ×{{ $row['b'] }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">Le carte in comune hanno le stesse quantità.</p>
                    @endforelse
                </x-bladewind.card>

                @if ($c['sideboard'])
                    <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                        <h3 class="mb-2 font-semibold text-gray-800 dark:text-gray-100">Sideboard</h3>
                        @foreach ($c['sideboard'] as $row)
                            <div class="flex justify-between gap-4 py-1 text-sm text-gray-800 dark:text-gray-200">
                                <a class="hover:underline" href="{{ $cardLink($row['card']) }}">{{ $row['card']->name }}</a>
                                <span class="font-semibold">A ×{{ $row['a'] }} · B ×{{ $row['b'] }}</span>
                            </div>
                        @endforeach
                    </x-bladewind.card>
                @endif

                {{-- In comune: richiudibile --}}
                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <div x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                            class="font-semibold text-gray-800 dark:text-gray-100">
                            In comune ({{ count($c['common']) }}) <span x-text="open ? '▲' : '▼'"></span>
                        </button>
                        <div x-show="open" x-cloak class="mt-2">
                            @forelse ($c['common'] as $row)
                                <div class="flex justify-between gap-4 py-1 text-sm text-gray-800 dark:text-gray-200">
                                    <a class="hover:underline" href="{{ $cardLink($row['card']) }}">{{ $row['card']->name }}</a>
                                    <span class="font-semibold">A ×{{ $row['a'] }} · B ×{{ $row['b'] }}</span>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500 dark:text-gray-400">Nessuna carta in comune.</p>
                            @endforelse
                        </div>
                    </div>
                </x-bladewind.card>

                {{-- Curve dei costi con barre CSS: niente grafici esterni, la pagina non dipende da una CDN --}}
                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <h3 class="mb-3 font-semibold text-gray-800 dark:text-gray-100">Curve dei costi</h3>
                    <div class="space-y-2 text-sm text-gray-800 dark:text-gray-200">
                        @foreach ($c['curveA'] as $cost => $countA)
                            @php $countB = $c['curveB'][$cost]; @endphp
                            <div class="flex items-center gap-3">
                                <span class="w-8 shrink-0 text-right font-medium">{{ $cost }}</span>
                                <div class="flex-1 space-y-1">
                                    <div class="flex items-center gap-2">
                                        <div class="h-3 rounded bg-indigo-500" style="width: {{ $countA / $maxBar * 100 }}%"></div>
                                        <span>{{ $countA }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="h-3 rounded bg-amber-500" style="width: {{ $countB / $maxBar * 100 }}%"></div>
                                        <span>{{ $countB }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        <span class="inline-block h-2 w-2 rounded bg-indigo-500"></span> A
                        <span class="ml-3 inline-block h-2 w-2 rounded bg-amber-500"></span> B
                    </p>
                </x-bladewind.card>
            @endif
        </div>
    </div>
</x-app-layout>
