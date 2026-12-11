@php
    // chiavi di $quantities, titolo, colore del badge ed etichetta: una sezione per ogni lista mostrata
    $sections =
        $mode === 'presenti'
            ? [
                [
                    'key' => 'present',
                    'title' => 'Copie possedute e libere',
                    'color' => '#16a34a',
                    'label' => 'Presente',
                    'empty' => 'Nessuna carta del mazzo è tra le copie libere della tua collezione.',
                ],
                [
                    'key' => 'proxy',
                    'title' => 'Coperte da proxy',
                    'color' => '#7c3aed',
                    'label' => 'Proxy',
                    'empty' => 'Nessuna carta del mazzo è coperta da proxy.',
                    'remove' => 'proxy',
                ],
                [
                    'key' => 'loaned',
                    'title' => 'Coperte da prestiti',
                    'color' => '#0d9488',
                    'label' => 'Prestito',
                    'empty' => 'Nessuna carta del mazzo è coperta da prestiti.',
                    'loans' => true,
                ],
            ]
            : [
                [
                    'key' => 'missing',
                    'title' => 'Mancanti del tutto',
                    'color' => '#dc2626',
                    'label' => 'Mancante',
                    'empty' => 'Non ti manca nessuna carta: hai tutto quello che serve.',
                    'actions' => true,
                ],
                [
                    'key' => 'reserved',
                    'title' => 'Impegnate in altri mazzi assemblati',
                    'color' => '#d97706',
                    'label' => 'In un altro mazzo',
                    'empty' => 'Nessuna carta di questo mazzo è impegnata in un altro mazzo assemblato.',
                    'actions' => true,
                ],
            ];

    $tabs = ['mancanti' => 'Carte mancanti', 'presenti' => 'Carte presenti'];

    $tiles = [
        'Richieste dal mazzo' => $summary['needed'],
        'Presenti' => $summary['present'],
        'Proxy' => $summary['proxy'],
        'Prestiti' => $summary['loaned'],
        'Impegnate altrove' => $summary['reserved'],
        'Mancanti' => $summary['missing'],
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Carte per {{ $deck->name }} <span
                    class="text-sm text-gray-500 dark:text-gray-400">v{{ $deck->version }}
                    · {{ $deck->user->name }}</span>
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('decks.show', [$deck->user->name, $deck->name, $deck->version]) }}">
                    <x-secondary-button type="button">Torna al mazzo</x-secondary-button>
                </a>
                <a href="{{ route('collection.index') }}">
                    <x-secondary-button type="button">La mia collezione</x-secondary-button>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Il confronto usa la <strong>tua</strong> collezione, anche se il mazzo è di un altro utente.
            </p>

            {{-- Riepilogo in copie --}}
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($tiles as $label => $value)
                    <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="text-2xl font-semibold text-gray-800 dark:text-gray-100">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Toggle mancanti / presenti: due link GET, la scelta resta nell'URL --}}
            <nav aria-label="Modalità"
                class="inline-flex overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('decks.gap', ['username' => $deck->user->name, 'deckname' => $deck->name, 'version' => $deck->version, 'mostra' => $key]) }}"
                        @if ($mode === $key) aria-current="page" @endif
                        class="px-4 py-2 text-sm font-medium transition-colors {{ $mode === $key ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }} {{ $loop->first ? '' : 'border-l border-gray-200 dark:border-gray-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            @foreach ($sections as $section)
                {{-- carte della sezione, nell'ordine di default di $cards --}}
                @php($rows = $cards->filter(fn($card) => isset($quantities[$section['key']][$card->id])))
                <x-bladewind.card class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="font-semibold text-gray-800 dark:text-gray-100">{{ $section['title'] }}</h3>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $rows->count() }} carte · {{ array_sum($quantities[$section['key']]) }} copie
                        </span>
                    </div>

                    @if ($rows->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $section['empty'] }}</p>
                    @else
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($rows as $card)
                                <x-deck-card-row :card="$card" :quantity="$quantities[$section['key']][$card->id]">
                                    <x-badge :color="$section['color']">{{ $section['label'] }}</x-badge>
                                    @if ($section['actions'] ?? false)
                                        <x-slot:actions>
                                            <x-gap-actions :card="$card" :variants="$variants[$card->id] ?? collect()" />
                                        </x-slot:actions>
                                    @endif
                                    @if (($section['remove'] ?? null) === 'proxy')
                                        <x-slot:actions>
                                            <button type="button" data-gap-proxy data-card="{{ $card->id }}" data-delta="-1"
                                                class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                                −1 proxy
                                            </button>
                                        </x-slot:actions>
                                    @endif
                                    @if ($section['loans'] ?? false)
                                        <x-slot:actions>
                                            {{-- una riga per prestito: nome di chi ha prestato, copie e pulsante "Restituita" (elimina la riga) --}}
                                            <ul class="space-y-1">
                                                @foreach ($loanLines[$card->id] ?? [] as $loan)
                                                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-gray-50 px-3 py-1.5 text-xs text-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                                        <span>{{ $loan->lender_name }} <span class="font-semibold">×{{ $loan->quantity }}</span></span>
                                                        <button type="button" data-gap-return data-loan="{{ $loan->id }}"
                                                            class="rounded-md border border-gray-300 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                                            Restituita
                                                        </button>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </x-slot:actions>
                                    @endif
                                </x-deck-card-row>
                            @endforeach
                        </ul>
                    @endif
                </x-bladewind.card>
            @endforeach
        </div>
    </div>

    {{-- Nomi già usati nei prestiti attivi dell'utente: suggerimenti per il campo "Prestata da" di <x-gap-actions> --}}
    <datalist id="lender-names">
        @foreach ($lenderNames as $lenderName)
            <option value="{{ $lenderName }}"></option>
        @endforeach
    </datalist>

    <script>
        // Azioni sulle righe (piani 20, 21 e 22: acquisti, proxy, prestiti). Ogni azione è una richiesta al server; poi la pagina si ricarica
        // perché mancanti/presenti/impegnate si calcolano lato server (DeckGapCalculator), conservando lo scorrimento.
        const GAP_SCROLL_KEY = 'gapScroll';

        const gapSend = async (url, method, payload) => {
            const response = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(payload),
            });
            if (!response.ok) throw new Error(response.status);
        };

        const gapRun = async (button, url, method, payload) => {
            button.disabled = true;
            try {
                await gapSend(url, method, payload);
                sessionStorage.setItem(GAP_SCROLL_KEY, String(window.scrollY));
                window.location.reload();
            } catch (e) {
                button.disabled = false;
                alert('Salvataggio non riuscito, riprova.');
            }
        };

        document.addEventListener('click', (event) => {
            const buy = event.target.closest('[data-gap-add]');
            if (buy) {
                gapRun(buy, "{{ route('collection.add') }}", 'POST', {
                    card_id: buy.dataset.card,
                    quantity: 1
                });
                return;
            }

            const proxy = event.target.closest('[data-gap-proxy]');
            if (proxy) {
                gapRun(proxy, "{{ route('proxy.adjust') }}", 'PATCH', {
                    card_id: proxy.dataset.card,
                    delta: parseInt(proxy.dataset.delta, 10)
                });
                return;
            }

            // Prestito: nome e copie stanno nel riquadro della stessa riga
            const loan = event.target.closest('[data-gap-loan]');
            if (loan) {
                const panel = loan.closest('[data-loan-panel]');
                const name = panel.querySelector('[data-loan-name]');
                const quantity = panel.querySelector('[data-loan-qty]');
                if (!name.reportValidity() || !quantity.reportValidity()) return;

                gapRun(loan, "{{ route('loans.store') }}", 'POST', {
                    card_id: loan.dataset.card,
                    lender_name: name.value.trim(),
                    quantity: parseInt(quantity.value, 10)
                });
                return;
            }

            // Restituita: elimina la riga del prestito
            const giveBack = event.target.closest('[data-gap-return]');
            if (giveBack) {
                gapRun(giveBack, "{{ route('loans.destroy', ['loan' => '__LOAN__']) }}".replace('__LOAN__', giveBack.dataset.loan), 'DELETE', {});
            }
        });

        const savedScroll = sessionStorage.getItem(GAP_SCROLL_KEY);
        if (savedScroll !== null) {
            sessionStorage.removeItem(GAP_SCROLL_KEY);
            window.scrollTo(0, parseInt(savedScroll, 10) || 0);
        }
    </script>
</x-app-layout>
