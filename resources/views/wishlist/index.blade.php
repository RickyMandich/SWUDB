<x-app-layout title="Lista desideri" description="Le carte che vuoi procurarti, con la quantità desiderata.">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">Lista desideri</h2>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6">
        <x-flash-message />

        <p class="text-sm text-gray-600 dark:text-gray-300">
            Quando compri una carta, in qualunque versione, il desiderio scende di una copia.
            Aggiungi le carte dalla loro scheda.
        </p>

        {{-- Completa la collezione fino a N copie (piano 37) --}}
        <form method="POST" action="{{ route('wishlist.fill') }}"
            onsubmit="return confirm('I desideri verranno aggiunti o aumentati, mai abbassati. Continuare?')"
            class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
            @csrf
            <h3 class="font-semibold text-gray-800 dark:text-gray-100">Completa la collezione</h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                Per ogni carta desideri quello che ti manca per arrivare a queste copie, contando tutte le versioni.
                Con 0 quel tipo di carta non cambia.
            </p>
            <p class="mt-2 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-200">
                Questa operazione non toglie e non abbassa mai i desideri: può solo aggiungerne o aumentarli.
            </p>
            <div class="mt-3 flex flex-wrap items-end gap-4">
                <label class="text-sm text-gray-700 dark:text-gray-200">
                    Carte del mazzo
                    <input type="number" name="copie" min="0" max="99" required value="{{ old('copie', 3) }}"
                        class="mt-1 block w-24 rounded-md border-gray-300 text-sm text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                </label>
                <label class="text-sm text-gray-700 dark:text-gray-200">
                    Leader e basi
                    <input type="number" name="copie_leader_basi" min="0" max="99" required value="{{ old('copie_leader_basi', 1) }}"
                        class="mt-1 block w-24 rounded-md border-gray-300 text-sm text-gray-800 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                </label>
                <x-primary-button>Completa</x-primary-button>
            </div>
            <x-input-error :messages="$errors->get('copie')" class="mt-2" />
            <x-input-error :messages="$errors->get('copie_leader_basi')" class="mt-2" />
        </form>

        {{-- Ordine delle carte, sia in pagina sia nella lista da copiare --}}
        <x-card-order-toggle :order="$order" />

        {{-- Lista da copiare o scaricare, nello stesso formato di quella delle mancanti --}}
        <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800"
            x-data="wishlistExport({{ \Illuminate\Support\Js::from($exportRows) }}, {{ \Illuminate\Support\Js::from($rarities) }}, {{ \Illuminate\Support\Js::from($exportName) }})">
            <h3 class="font-semibold text-gray-800 dark:text-gray-100">Lista da copiare o scaricare</h3>

            @if (count($exportRows) === 0)
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">La lista desideri è vuota.</p>
            @else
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
                        class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">Copia</button>
                    <button type="button" @click="download()" :disabled="items.length === 0"
                        class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Scarica
                        .txt</button>
                    <span class="text-xs text-gray-500 dark:text-gray-400" x-text="`${items.length} carte · ${total} copie`"></span>
                    <span class="text-xs text-green-700 dark:text-green-400" x-text="note" role="status"></span>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($cards as $card)
                <div class="h-full">
                    <x-card :card="$card">
                        <div class="space-y-2 rounded-lg border border-gray-200 bg-white p-2 dark:border-gray-700 dark:bg-gray-800">
                            <div class="flex items-center justify-center gap-3 text-sm text-gray-800 dark:text-gray-100">
                                <button type="button" data-wish data-card="{{ $card->id }}" data-delta="-1" aria-label="Meno una copia"
                                    class="rounded-md border border-gray-300 px-2 py-1 font-semibold hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:hover:bg-gray-700">−</button>
                                <span>Desiderate: <strong>{{ $wishes[$card->id] }}</strong></span>
                                <button type="button" data-wish data-card="{{ $card->id }}" data-delta="1" aria-label="Una copia in più"
                                    class="rounded-md border border-gray-300 px-2 py-1 font-semibold hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:hover:bg-gray-700">+</button>
                            </div>
                            <div class="flex flex-wrap items-center justify-center gap-2">
                                <x-gap-actions :card="$card" :variants="$variants[$card->id] ?? collect()" :proxy="false" :loan="false" />
                                <button type="button" data-wish data-card="{{ $card->id }}" data-delta="-{{ $wishes[$card->id] }}"
                                    class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Togli</button>
                            </div>
                        </div>
                    </x-card>
                </div>
            @endforeach
            @if ($cards->total() === 0)
                <p class="col-span-full text-center text-gray-800 dark:text-gray-200">Non hai ancora desiderato nessuna carta.</p>
            @endif
        </div>

        <div>
            {{ $cards->links() }}
        </div>
    </div>

    <script>
        // Lista da copiare o scaricare: stesso formato di decks/gap, {quantità}x {espansione} {numero} {nome} - {titolo} ({rarità})
        document.addEventListener('alpine:init', () => {
            Alpine.data('wishlistExport', (rows, rarities, fileName) => ({
                rows,
                selected: [...rarities],
                note: '',

                get items() {
                    return this.rows.filter((row) => this.selected.includes(row.rarity) && row.quantity > 0);
                },

                get total() {
                    return this.items.reduce((sum, row) => sum + row.quantity, 0);
                },

                get text() {
                    return this.items
                        .map((row) => `${row.quantity}x ${row.expansion} ${row.number} ${row.name}${row.title ? ' - ' + row.title : ''} (${row.rarity})`)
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
                        this.$refs.preview.select();
                        this.flash(document.execCommand('copy') ? 'Copiato' : 'Copia non riuscita');
                    }
                },

                download() {
                    const url = URL.createObjectURL(new Blob([this.text + '\n'], { type: 'text/plain;charset=utf-8' }));
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = fileName + '-desideri.txt';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    URL.revokeObjectURL(url);
                },
            }));
        });

        // Azioni sulle righe: ogni azione è una richiesta al server, poi la pagina si ricarica (conservando lo scorrimento)
        const WISH_SCROLL_KEY = 'wishScroll';

        const wishRun = async (button, url, method, payload) => {
            button.disabled = true;
            try {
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
                sessionStorage.setItem(WISH_SCROLL_KEY, String(window.scrollY));
                window.location.reload();
            } catch (e) {
                button.disabled = false;
                alert('Salvataggio non riuscito, riprova.');
            }
        };

        document.addEventListener('click', (event) => {
            // "Comprata +1" e menu varianti (componente gap-actions): aggiunge alla collezione, il server toglie la riga dei desideri
            const buy = event.target.closest('[data-gap-add]');
            if (buy) {
                wishRun(buy, "{{ route('collection.add') }}", 'POST', { card_id: buy.dataset.card, quantity: 1 });
                return;
            }

            const wish = event.target.closest('[data-wish]');
            if (wish) {
                wishRun(wish, "{{ route('wishlist.adjust') }}", 'PATCH', {
                    card_id: wish.dataset.card,
                    delta: parseInt(wish.dataset.delta, 10),
                });
            }
        });

        const wishScroll = sessionStorage.getItem(WISH_SCROLL_KEY);
        if (wishScroll !== null) {
            sessionStorage.removeItem(WISH_SCROLL_KEY);
            window.scrollTo(0, parseInt(wishScroll, 10) || 0);
        }
    </script>
</x-app-layout>
