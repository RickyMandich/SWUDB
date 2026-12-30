<x-app-layout title="Gestione prezzi">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Gestione prezzi Cardmarket</h2>
    </x-slot>

    <div class="max-w-5xl mx-auto py-6 px-4 space-y-6 text-gray-800 dark:text-gray-200">
        <x-flash-message />

        @if ($errors->any())
            <div class="px-4 py-2 rounded-sm text-white bg-red-600">{{ $errors->first() }}</div>
        @endif

        {{-- stato dell'importazione --}}
        <section class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-4 space-y-3">
            @if ($status)
                <p class="text-sm">
                    Ultimo aggiornamento: {{ \Illuminate\Support\Carbon::parse($status['at'])->format('d/m/Y H:i') }}
                    @isset($status['price_date'])
                        · listino del {{ \Illuminate\Support\Carbon::parse($status['price_date'])->format('d/m/Y') }}
                        · {{ $status['priced'] }} stampe con prezzo
                    @endisset
                </p>
                @if ($status['error'])
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $status['error'] }}</p>
                @endif
            @else
                <p class="text-sm">I prezzi non sono ancora stati importati.</p>
            @endif
            <form method="POST" action="{{ route('admin.prices.refresh') }}" class="flex flex-wrap items-center gap-4">
                @csrf
                <x-primary-button>Aggiorna adesso</x-primary-button>
                <label class="text-sm inline-flex items-center gap-2">
                    <input type="checkbox" name="rematch" value="1" class="rounded-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    rifai anche gli abbinamenti automatici (quelli scelti a mano restano)
                </label>
            </form>
        </section>

        {{-- abbinamenti --}}
        <section class="space-y-3">
            <nav class="flex flex-wrap gap-2 text-sm">
                @foreach ($filters as $key => $label)
                    <a href="{{ route('admin.prices.index', ['filtro' => $key, 'cerca' => $search ?: null]) }}"
                        class="px-3 py-1 rounded-md {{ $filter === $key ? 'bg-indigo-600 text-white' : 'bg-gray-200 dark:bg-gray-700' }}">
                        {{ $label }}
                        ({{ $key === 'all' ? $counts->sum() : $counts->get($key, 0) }})
                    </a>
                @endforeach
            </nav>
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="filtro" value="{{ $filter }}">
                <x-text-input name="cerca" :value="$search" placeholder="Nome o codice espansione" class="grow" />
                <x-primary-button>Cerca</x-primary-button>
            </form>

            @forelse ($prices as $price)
                @php
                    $options = $price->name_en ? $candidates->get(\App\Services\Cardmarket\CardmarketMatcher::nameKey($price->name_en), collect()) : collect();
                    $current = $price->product_id ? "{$price->product_id}:{$price->finish}" : ($price->match_status === 'manual' ? 'none' : 'auto');
                    $listed = false;
                @endphp
                <article class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-4 flex flex-wrap gap-4">
                    <div class="w-24 shrink-0">
                        @if ($price->card->front_art)
                            <img src="{{ $price->card->front_art }}" alt="{{ $price->card->name }}" loading="lazy" class="w-full rounded-md">
                        @endif
                    </div>
                    <div class="grow min-w-60 space-y-2">
                        <p class="font-semibold">
                            <a class="underline" href="{{ route('cards.show', [$price->card->expansion, $price->card->number]) }}">
                                {{ $price->card->expansion }} {{ $price->card->number }}
                            </a>
                            · {{ $price->card->name }}
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ $price->name_en ?: 'nome inglese non trovato' }} · {{ $price->card->variant_code ?: 'base' }}
                            · prezzo: {{ \App\Models\CardPrice::format($price->avg7) }}
                            @if ($price->product_id)
                                · <a class="underline" target="_blank" rel="noopener" href="{{ \App\Models\CardPrice::productUrl($price->product_id) }}">prodotto attuale</a>
                            @endif
                        </p>

                        <form method="POST" action="{{ route('admin.prices.update', $price) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PUT')
                            <x-select-input name="choice" class="max-w-full">
                                <option value="auto" @selected($current === 'auto')>Automatico</option>
                                <option value="none" @selected($current === 'none')>Nessun prodotto</option>
                                @foreach ($options as $product)
                                    @foreach (array_filter(explode(',', $product->finishes)) as $finish)
                                        @php
                                            $value = "{$product->id}:{$finish}";
                                            $listed = $listed || $value === $current;
                                        @endphp
                                        <option value="{{ $value }}" @selected($current === $value)>
                                            esp. {{ $product->expansion_id }} · {{ $product->id }} · {{ $finish }} ·
                                            {{ \App\Models\CardPrice::format(($finish === 'foil' ? $product->avg7_foil : $product->avg7) === null ? null : (float) ($finish === 'foil' ? $product->avg7_foil : $product->avg7)) }}
                                        </option>
                                    @endforeach
                                @endforeach
                                @if (! $listed && $price->product_id)
                                    <option value="{{ $current }}" selected>{{ $price->product_id }} · {{ $price->finish }}</option>
                                @endif
                            </x-select-input>
                            <x-text-input type="number" name="product_id" min="1" placeholder="altro id prodotto" class="w-40" />
                            <x-select-input name="finish">
                                <option value="normal">normal</option>
                                <option value="foil" @selected($price->finish === 'foil')>foil</option>
                            </x-select-input>
                            <x-primary-button>{{ $price->match_status === 'guess' ? 'Conferma' : 'Salva' }}</x-primary-button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="text-sm">Nessuna carta in questo elenco.</p>
            @endforelse

            {{ $prices->links() }}
        </section>

        {{-- espansioni Cardmarket --}}
        <details class="bg-white dark:bg-gray-800 shadow-sm rounded-lg p-4">
            <summary class="cursor-pointer font-semibold">Espansioni Cardmarket e nostri codici set</summary>
            <p class="text-sm text-gray-600 dark:text-gray-400 my-2">
                Cardmarket dà solo il numero dell'espansione. Indica quali nostri set possono prenderne i prodotti, separati da virgola e in ordine di priorità.
            </p>
            <div class="space-y-2">
                @foreach ($expansions as $expansion)
                    <form method="POST" action="{{ route('admin.prices.expansion', $expansion->id) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        @method('PUT')
                        <span class="w-16 font-mono">{{ $expansion->id }}</span>
                        <x-text-input name="set_codes" :value="$expansion->set_codes" class="w-56" />
                        <x-primary-button>Salva</x-primary-button>
                        <span class="text-xs text-gray-600 dark:text-gray-400">{{ $expansion->products }} prodotti{{ $expansion->sample ? ': '.$expansion->sample : '' }}</span>
                    </form>
                @endforeach
            </div>
        </details>
    </div>
</x-app-layout>
