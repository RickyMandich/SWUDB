{{-- "Aggiungi ai desideri" (piano 36): pulsante e riquadro con l'elenco di ciò che verrà aggiunto --}}
<div x-data="deckWishlist({{ \Illuminate\Support\Js::from($exportRows) }}, {{ \Illuminate\Support\Js::from((object) $wishes->all()) }})">
    <button type="button" x-on:click="$dispatch('open-modal', 'deck-wishlist')"
        class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
        Aggiungi ai desideri
    </button>

    <x-modal name="deck-wishlist" maxWidth="lg">
        <div class="space-y-4 p-4 text-gray-800 dark:text-gray-100 sm:p-6">
            <h3 class="text-lg font-semibold">Aggiungi ai desideri</h3>

            <div class="space-y-2 text-sm">
                <label class="flex items-center gap-2">
                    <input type="checkbox" x-model="proxy" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                    Includi le carte per cui ho una proxy
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" x-model="reserved" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                    Includi le carte che sono in altri mazzi
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" x-model="loaned" class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                    Includi le carte che ho in prestito
                </label>
            </div>

            <ul class="max-h-80 divide-y divide-gray-200 overflow-y-auto text-sm dark:divide-gray-700">
                <template x-for="item in items" :key="item.row.id">
                    <li class="flex justify-between gap-3 py-1">
                        <span x-text="`${item.quantity} × ${item.row.name}${item.row.title ? ' - ' + item.row.title : ''} (${item.row.expansion} ${item.row.number})`"></span>
                        <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400" x-show="wishes[item.row.id]" x-text="`già desiderate ${wishes[item.row.id]}`"></span>
                    </li>
                </template>
            </ul>
            <p class="text-sm text-gray-500 dark:text-gray-400" x-show="items.length === 0">Con queste scelte non c'è nessuna carta da aggiungere.</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                <span x-text="`${items.length} carte · ${total} copie`"></span>. Se ne desideri già di più, la quantità resta com'è.
            </p>

            <div class="flex justify-end gap-2">
                <x-secondary-button type="button" x-on:click="$dispatch('close')">Annulla</x-secondary-button>
                <button type="button" x-on:click="save()" :disabled="saving || items.length === 0"
                    class="rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold uppercase text-white hover:bg-indigo-700 disabled:opacity-50">
                    Aggiungi
                </button>
            </div>
        </div>
    </x-modal>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('deckWishlist', (rows, wishes) => ({
            rows,
            wishes,
            proxy: true,
            reserved: false,
            loaned: true,
            saving: false,

            // stessa formula di WishlistFiller::fromGap() (in exportRows `missing` comprende già le impegnate altrove)
            get items() {
                return this.rows
                    .map((row) => {
                        const missing = row.missing - row.reserved;
                        const proxiesOnMissing = Math.min(row.proxy, missing);
                        const quantity = missing - (this.proxy ? 0 : proxiesOnMissing) +
                            (this.reserved ? row.reserved - (this.proxy ? 0 : row.proxy - proxiesOnMissing) : 0) +
                            (this.loaned ? row.loaned : 0);

                        return { row, quantity };
                    })
                    .filter((item) => item.quantity > 0);
            },

            get total() {
                return this.items.reduce((sum, item) => sum + item.quantity, 0);
            },

            // il server ricalcola l'elenco dalle tre scelte: non si inviano le quantità
            async save() {
                this.saving = true;
                try {
                    const response = await fetch("{{ route('wishlist.from-deck') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            deck_id: {{ $deck->id }},
                            include_proxy: this.proxy,
                            include_reserved: this.reserved,
                            include_loaned: this.loaned,
                        }),
                    });
                    if (!response.ok) throw new Error(response.status);
                    window.location.reload();
                } catch (e) {
                    this.saving = false;
                    alert('Salvataggio non riuscito, riprova.');
                }
            },
        }));
    });
</script>
