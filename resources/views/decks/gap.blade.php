@php
    // chiavi di $quantities, titolo, colore del badge ed etichetta: una sezione per ogni lista mostrata
    // `actions` = pulsanti Comprata/Proxy/Prestito; `loans` = righe dei prestiti con "Restituita"; `all` = vista "Tutte"
    // le proxy non coprono le carte: sulle righe mancanti/impegnate c'è l'avviso "Proxy utilizzabile" con "−1 proxy"
    $sections = match ($mode) {
        'tutte' => [
            [
                'key' => 'all',
                'title' => 'Tutte le carte del mazzo',
                'empty' => 'Il mazzo non ha carte.',
                'all' => true,
            ],
        ],
        'presenti' => [
            [
                'key' => 'present',
                'title' => 'Copie possedute e libere',
                'color' => '#16a34a',
                'label' => 'Presente',
                'empty' => 'Nessuna carta del mazzo è tra le copie libere della tua collezione.',
            ],
            [
                'key' => 'loaned',
                'title' => 'Coperte da prestiti',
                'color' => '#0d9488',
                'label' => 'Prestito',
                'empty' => 'Nessuna carta del mazzo è coperta da prestiti.',
                'loans' => true,
            ],
        ],
        default => [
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
        ],
    };

    // badge della vista "Tutte": chiavi di $breakdown; "proxy" per ultima perché non è una quota a sé, sta dentro impegnate + mancanti
    $allBadges = [
        'present' => ['label' => 'Presente', 'color' => '#16a34a'],
        'loaned' => ['label' => 'Prestito', 'color' => '#0d9488'],
        'reserved' => ['label' => 'In un altro mazzo', 'color' => '#d97706'],
        'missing' => ['label' => 'Mancante', 'color' => '#dc2626'],
        'proxy' => ['label' => 'Proxy utilizzabile', 'color' => '#7c3aed'],
    ];

    $tabs = ['mancanti' => 'Carte mancanti', 'presenti' => 'Carte presenti', 'tutte' => 'Tutte'];

    $tiles = [
        'Richieste dal mazzo' => $summary['needed'],
        'Presenti' => $summary['present'],
        'Prestiti' => $summary['loaned'],
        'Proxy utilizzabili' => $summary['proxy'],
        'Impegnate altrove' => $summary['reserved'],
        'Mancanti' => $summary['missing'],
    ];

    // nome del file scaricato dalla lista
    $exportName = (\Illuminate\Support\Str::slug($deck->name) ?: 'mazzo') . "-v{$deck->version}-mancanti";
@endphp
<x-app-layout :title="'Carte per ' . $deck->name">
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
                Le copie si usano nell'ordine: possedute, prestate. I prestiti valgono solo per questo mazzo. Le proxy non contano: quelle carte restano tra le mancanti, con l'avviso che puoi usare la proxy.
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

            {{-- Quanto costa (piano 54) --}}
            @if ($prices !== [])
                <div class="rounded-lg border border-indigo-300 bg-white p-4 dark:border-indigo-700 dark:bg-gray-800">
                    <dl class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Costo delle mancanti</dt>
                            <dd class="text-2xl font-semibold text-gray-800 dark:text-gray-100">{{ \App\Models\CardPrice::format($costs['missing']['total']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Comprando anche quelle impegnate altrove</dt>
                            <dd class="text-2xl font-semibold text-gray-800 dark:text-gray-100">{{ \App\Models\CardPrice::format($costs['missing']['total'] + $costs['reserved']['total']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Valore di tutto il mazzo</dt>
                            <dd class="text-2xl font-semibold text-gray-800 dark:text-gray-100">{{ \App\Models\CardPrice::format($costs['needed']['total']) }}</dd>
                        </div>
                    </dl>
                    @if ($costs['missing']['unpriced'] + $costs['reserved']['unpriced'] > 0)
                        <p class="mt-2 text-sm text-amber-700 dark:text-amber-400">
                            Totali parziali: senza prezzo {{ $costs['missing']['unpriced'] }} copie mancanti e {{ $costs['reserved']['unpriced'] }} impegnate altrove.
                        </p>
                    @endif
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Per ogni carta si conta la versione che costa meno.</p>
                    <x-price-source class="mt-1" />
                </div>
            @endif

            {{-- Un pulsante per persona: restituisce tutte le sue carte prestate per questo mazzo --}}
            @if ($deckLenders->isNotEmpty())
                <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Prestiti per questo mazzo</h3>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($deckLenders as $lender => $copies)
                            <x-secondary-button type="button" data-gap-return-all="{{ $lender }}">
                                Restituisci tutto a {{ $lender }} ({{ $copies }})
                            </x-secondary-button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (count($exportRows) > 0)
                @include('decks.partials.wishlist-modal')
            @endif

            {{-- Lista da copiare o scaricare: le mancanti del tutto e quelle impegnate altrove contano come mancanti, anche se c'è una proxy (una casella le esclude); i prestiti si aggiungono con la casella --}}
            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800"
                x-data="gapExport({{ \Illuminate\Support\Js::from($exportRows) }}, {{ \Illuminate\Support\Js::from($rarities) }}, {{ \Illuminate\Support\Js::from($exportName) }})">
                <h3 class="font-semibold text-gray-800 dark:text-gray-100">Lista da copiare o scaricare</h3>

                @if (count($exportRows) === 0)
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Non c'è nessuna carta da elencare: non ti manca nulla e non hai prestiti per questo mazzo.</p>
                @else
                    <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-700 dark:text-gray-200">
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" x-model="excludeProxy" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                            Escludi quelle di cui ho una proxy
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" x-model="includeLoaned" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                            Includi le copie coperte da prestiti
                        </label>
                    </div>

                    <fieldset class="mt-3">
                        <legend class="text-xs text-gray-500 dark:text-gray-400">Rarità</legend>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-2 text-sm text-gray-700 dark:text-gray-200">
                            @foreach ($rarities as $rarity)
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" value="{{ $rarity }}" x-model="selected"
                                        class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                                    {{ $rarity }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <textarea x-ref="preview" readonly rows="8" :value="text" aria-label="Anteprima della lista"
                        class="mt-3 block w-full rounded-md border-gray-300 font-mono text-xs text-gray-900 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"></textarea>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <button type="button" @click="copy()" :disabled="items.length === 0"
                            class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
                            Copia
                        </button>
                        <button type="button" @click="download()" :disabled="items.length === 0"
                            class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            Scarica .txt
                        </button>
                        <span class="text-xs text-gray-500 dark:text-gray-400" x-text="`${items.length} carte · ${total} copie`"></span>
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-200" x-show="cost" x-text="cost"></span>
                        <span class="text-xs text-green-700 dark:text-green-400" x-text="note" role="status"></span>
                    </div>
                @endif
            </div>

            {{-- PDF delle proxy da stampare, con i segnalini e i token personali (piano 53) --}}
            @include('decks.partials.proxy-print', ['fileName' => (\Illuminate\Support\Str::slug($deck->name) ?: 'mazzo') . "-v{$deck->version}-proxy"])

            {{-- Ordine delle carte, sia in pagina sia nella lista da copiare --}}
            <x-card-order-toggle :order="$order" />

            @if ($prices !== [])
                <a href="{{ request()->fullUrlWithQuery(['prezzo' => $byPrice ? null : 1]) }}" @if ($byPrice) aria-current="true" @endif
                    class="inline-block rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium dark:border-gray-700 {{ $byPrice ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 dark:bg-gray-800 dark:text-gray-200' }}">
                    Più care prima
                </a>
            @endif

            {{-- Toggle mancanti / presenti / tutte: tre link GET, la scelta resta nell'URL --}}
            <nav aria-label="Modalità"
                class="inline-flex overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('decks.gap', ['username' => $deck->user->name, 'deckname' => $deck->name, 'version' => $deck->version, 'mostra' => $key, 'prezzo' => $byPrice ? 1 : null]) }}"
                        @if ($mode === $key) aria-current="page" @endif
                        class="px-4 py-2 text-sm font-medium transition-colors {{ $mode === $key ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }} {{ $loop->first ? '' : 'border-l border-gray-200 dark:border-gray-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            @foreach ($sections as $section)
                {{-- carte della sezione, nell'ordine scelto (quello di $cards) --}}
                @php
                    $rows = $cards->filter(fn($card) => isset($quantities[$section['key']][$card->id]));
                @endphp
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
                                @php
                                    $b = $breakdown[$card->id] ?? [];
                                    $held = $otherDecks[$card->id] ?? [];
                                    $lines = $loanLines[$card->id] ?? collect();

                                    $rowProxy = 0; // copie di questa riga per cui c'è una proxy
                                    if ($section['all'] ?? false) {
                                        // vista "Tutte": i pulsanti dipendono da cosa manca e da quante proxy ci sono
                                        $shortfall = ($b['reserved'] ?? 0) + ($b['missing'] ?? 0);
                                        $canBuy = $canLoan = $shortfall > 0;
                                        $canProxy = $shortfall > ($b['proxy'] ?? 0);
                                        $canRemoveProxy = ($b['proxy'] ?? 0) > 0;
                                        $showLines = $lines->isNotEmpty();
                                    } else {
                                        $actions = (bool) ($section['actions'] ?? false);
                                        if ($actions) {
                                            // le proxy si assegnano prima alle mancanti, quelle che avanzano alle impegnate: così non si contano due volte
                                            $toMissing = min($b['proxy'] ?? 0, $b['missing'] ?? 0);
                                            $rowProxy = $section['key'] === 'missing' ? $toMissing : ($b['proxy'] ?? 0) - $toMissing;
                                        }
                                        $canBuy = $canLoan = $actions;
                                        $canProxy = $actions && $quantities[$section['key']][$card->id] > $rowProxy;
                                        $canRemoveProxy = $rowProxy > 0;
                                        $showLines = (bool) ($section['loans'] ?? false);
                                    }
                                    $hasActions = $canBuy || $canProxy || $canLoan || $canRemoveProxy || $showLines || count($held) > 0;
                                @endphp
                                <x-deck-card-row :card="$card" :quantity="$quantities[$section['key']][$card->id]">
                                    @if ($section['all'] ?? false)
                                        <span class="flex flex-wrap justify-end gap-1">
                                            @foreach ($allBadges as $key => $meta)
                                                @if (($b[$key] ?? 0) > 0)
                                                    <x-badge :color="$meta['color']">{{ $meta['label'] }} ×{{ $b[$key] }}</x-badge>
                                                @endif
                                            @endforeach
                                        </span>
                                    @else
                                        <span class="flex flex-wrap justify-end gap-1">
                                            <x-badge :color="$section['color']">{{ $section['label'] }}</x-badge>
                                            @if ($rowProxy > 0)
                                                <x-badge :color="$allBadges['proxy']['color']">{{ $allBadges['proxy']['label'] }} ×{{ $rowProxy }}</x-badge>
                                            @endif
                                        </span>
                                    @endif
                                    @if ($prices !== [])
                                        <x-slot:price>
                                            @if (isset($prices[$card->id]))
                                                @php($offer = $prices[$card->id])
                                                {{ \App\Models\CardPrice::format($offer['price']) }} l'una
                                                @if ($offer['variant'])
                                                    · <a class="underline" href="{{ route('cards.show', [$offer['expansion'], $offer['number']]) }}">{{ $offer['variant'] }} {{ $offer['expansion'] }} {{ $offer['number'] }}</a>
                                                @endif
                                                @if ($offer['guess'])
                                                    · <span title="Abbinamento Cardmarket dedotto, non ancora controllato">dedotto</span>
                                                @endif
                                                · <strong class="text-sm text-gray-800 dark:text-gray-100">{{ \App\Models\CardPrice::format($offer['price'] * $quantities[$section['key']][$card->id]) }}</strong>
                                            @else
                                                senza prezzo
                                            @endif
                                        </x-slot:price>
                                    @endif
                                    @if ($hasActions)
                                        <x-slot:actions>
                                            {{-- in quali altri mazzi assemblati si trova la carta --}}
                                            @if (count($held) > 0)
                                                <p class="mb-2 text-xs text-amber-700 dark:text-amber-400">
                                                    Anche in: {{ collect($held)->map(fn($h) => $h['deck'] . ' v' . $h['version'] . ' ×' . $h['quantity'])->join(', ') }}
                                                </p>
                                            @endif
                                            @if ($canRemoveProxy)
                                                <button type="button" data-gap-proxy data-card="{{ $card->id }}" data-delta="-1"
                                                    class="mb-2 rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                                                    −1 proxy
                                                </button>
                                            @endif
                                            @if ($canBuy || $canProxy || $canLoan)
                                                <x-gap-actions :card="$card" :variants="$variants[$card->id] ?? collect()"
                                                    :buy="$canBuy" :proxy="$canProxy" :loan="$canLoan"
                                                    :missing="($section['all'] ?? false) ? $shortfall : $quantities[$section['key']][$card->id]" />
                                            @endif
                                            @if ($showLines)
                                                {{-- una riga per prestito di questo mazzo: nome di chi ha prestato, copie e "Restituita" (elimina la riga) --}}
                                                <div class="mt-2">
                                                    <x-gap-loan-lines :lines="$lines" />
                                                </div>
                                            @endif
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
        // Lista da copiare o scaricare (piano 23): si compone qui dal JSON della pagina, così le caselle (proxy, prestiti, rarità) rispondono subito.
        // Formato di ogni riga: {quantità}x {espansione} {numero} {nome} - {titolo} ({rarità}); senza titolo si toglie anche " - ".
        document.addEventListener('alpine:init', () => {
            Alpine.data('gapExport', (rows, rarities, fileName) => ({
                rows,
                excludeProxy: false,
                includeLoaned: false,
                selected: [...rarities],
                note: '',

                // righe da elencare con la quantità richiesta: mancanti (anche impegnate altrove), meno quelle con proxy se escluse, più i prestiti se scelti, solo per le rarità selezionate
                get items() {
                    return this.rows
                        .filter((row) => this.selected.includes(row.rarity))
                        .map((row) => ({
                            row,
                            quantity: row.missing - (this.excludeProxy ? row.proxy : 0) + (this.includeLoaned ? row.loaned : 0),
                        }))
                        .filter((item) => item.quantity > 0);
                },

                get total() {
                    return this.items.reduce((sum, item) => sum + item.quantity, 0);
                },

                // costo stimato delle righe in elenco (piano 54)
                get cost() {
                    const priced = this.items.filter((item) => item.row.price !== null);
                    if (priced.length === 0) return '';
                    const sum = priced.reduce((total, item) => total + item.row.price * item.quantity, 0);
                    const without = this.items.length - priced.length;
                    return `costo stimato ${new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' }).format(sum)}` + (without ? ` (${without} carte senza prezzo)` : '');
                },

                get text() {
                    return this.items
                        .map(({ row, quantity }) => `${quantity}x ${row.expansion} ${row.number} ${row.name}${row.title ? ' - ' + row.title : ''} (${row.rarity})`)
                        .join('\n');
                },

                flash(message) {
                    this.note = message;
                    setTimeout(() => (this.note = ''), 2500);
                },

                async copy() {
                    try {
                        await navigator.clipboard.writeText(this.text);
                        this.flash('Copiato');
                    } catch (e) {
                        // senza Clipboard API (pagina non sicura) si copia dall'anteprima
                        this.$refs.preview.select();
                        this.flash(document.execCommand('copy') ? 'Copiato' : 'Copia non riuscita');
                    }
                },

                download() {
                    const url = URL.createObjectURL(new Blob([this.text + '\n'], { type: 'text/plain;charset=utf-8' }));
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = fileName + '.txt';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    URL.revokeObjectURL(url);
                },
            }));
        });

        // Azioni sulle righe (piani 20, 21, 22 e 23: acquisti, proxy, prestiti). Ogni azione è una richiesta al server; poi la pagina si ricarica
        // perché mancanti/presenti/impegnate si calcolano lato server (DeckGapCalculator), conservando lo scorrimento.
        const GAP_SCROLL_KEY = 'gapScroll';
        const GAP_DECK_ID = {{ $deck->id }}; // i prestiti sono per mazzo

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
                    quantity: parseInt(buy.dataset.quantity || '1', 10)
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

            // Prestito: nome e copie stanno nel riquadro della stessa riga; il prestito vale per il mazzo di questa pagina
            const loan = event.target.closest('[data-gap-loan]');
            if (loan) {
                const panel = loan.closest('[data-loan-panel]');
                const name = panel.querySelector('[data-loan-name]');
                const quantity = panel.querySelector('[data-loan-qty]');
                if (!name.reportValidity() || !quantity.reportValidity()) return;

                gapRun(loan, "{{ route('loans.store') }}", 'POST', {
                    card_id: loan.dataset.card,
                    deck_id: GAP_DECK_ID,
                    lender_name: name.value.trim(),
                    quantity: parseInt(quantity.value, 10)
                });
                return;
            }

            // Restituisci tutto: elimina i prestiti di una persona per questo mazzo, dopo conferma
            const giveBackAll = event.target.closest('[data-gap-return-all]');
            if (giveBackAll) {
                const lender = giveBackAll.dataset.gapReturnAll;
                if (confirm(`Segnare come restituite tutte le carte prestate da ${lender} per questo mazzo?`)) {
                    gapRun(giveBackAll, "{{ route('loans.destroy-lender') }}", 'DELETE', {
                        deck_id: GAP_DECK_ID,
                        lender_name: lender
                    });
                }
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
