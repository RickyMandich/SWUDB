{{-- resources/views/components/gap-actions.blade.php --}}
{{-- Pulsanti di una riga di decks/gap. I click sono gestiti dallo script di decks/gap.blade.php (delegazione sugli attributi data-gap-*) --}}
{{-- Il campo del nome del prestito usa il <datalist id="lender-names"> della pagina (un solo elenco per tutte le righe) --}}
{{-- Flag: `buy` mostra "Comprata +1", `proxy` mostra "Proxy +1", `loan` mostra "Prestito" (il prestito è per il mazzo della pagina, che lo script manda come deck_id); `missing` > 1 aggiunge i pulsanti per comprarle tutte insieme --}}
@props(['card', 'variants' => collect(), 'buy' => true, 'proxy' => true, 'loan' => true, 'missing' => 0])
<div class="flex flex-wrap items-center gap-2" x-data="{ menu: false, loan: false }" @click.outside="loan = false">
    {{-- Comprata: il pulsante principale aggiunge la versione base, la freccia permette di scegliere una variante --}}
    @if ($buy)
        <div class="relative inline-flex rounded-md shadow-xs">
            <button type="button" data-gap-add data-card="{{ $card->id }}"
                class="{{ $variants->isNotEmpty() ? 'rounded-l-md' : 'rounded-md' }} bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-50">
                Comprata +1
            </button>
            @if ($variants->isNotEmpty())
                <button type="button" @click="menu = !menu" @click.outside="menu = false" aria-haspopup="true"
                    :aria-expanded="menu" aria-label="Scegli la versione acquistata"
                    class="rounded-r-md border-l border-green-800 bg-green-600 px-2 py-1.5 text-xs font-semibold text-white hover:bg-green-700">
                    ▾
                </button>
                <ul x-show="menu" style="display: none;"
                    class="absolute left-0 top-full z-20 mt-1 max-h-64 w-60 overflow-y-auto rounded-md border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                    @foreach ($variants as $variant)
                        <li class="flex items-center">
                            <button type="button" data-gap-add data-card="{{ $variant->id }}"
                                class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm text-gray-800 hover:bg-gray-100 dark:text-gray-100 dark:hover:bg-gray-700">
                                <span>{{ $variant->variant_type ?? 'Variante' }}</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $variant->expansion }}-{{ $variant->number }}</span>
                            </button>
                            @if ($missing > 1)
                                <button type="button" data-gap-add data-card="{{ $variant->id }}" data-quantity="{{ $missing }}"
                                    aria-label="Comprate tutte e {{ $missing }} in questa versione"
                                    class="mr-2 shrink-0 rounded-md bg-green-600 px-2 py-1 text-xs font-semibold text-white hover:bg-green-700 disabled:opacity-50">
                                    ×{{ $missing }}
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if ($buy && $missing > 1)
        <button type="button" data-gap-add data-card="{{ $card->id }}" data-quantity="{{ $missing }}"
            class="rounded-md border border-green-600 px-3 py-1.5 text-xs font-semibold text-green-700 hover:bg-green-50 disabled:opacity-50 dark:text-green-400 dark:hover:bg-gray-700">
            Comprate tutte (+{{ $missing }})
        </button>
    @endif

    {{-- Proxy: ne aggiunge 1 (le proxy sono dell'utente, per carta originale; non coprono le copie mancanti, che restano tali) --}}
    @if ($proxy)
        <button type="button" data-gap-proxy data-card="{{ $card->id }}" data-delta="1"
            class="rounded-md bg-violet-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-violet-700 disabled:opacity-50">
            Proxy +1
        </button>
    @endif

    {{-- Prestito: copie prese da un altro giocatore (nome libero) per questo mazzo. Il riquadro sta nel flusso della riga (non è un menu assoluto) per non uscire dallo schermo del telefono --}}
    @if ($loan)
        <button type="button" @click="loan = !loan" aria-haspopup="true" :aria-expanded="loan"
            class="rounded-md bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-teal-700">
            Prestito
        </button>

        <div x-show="loan" style="display: none;" data-loan-panel
            class="flex w-full flex-wrap items-end gap-2 rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900">
            <label class="min-w-40 flex-1 text-xs text-gray-600 dark:text-gray-300">
                Prestata da
                <input type="text" list="lender-names" maxlength="100" required autocomplete="off" data-loan-name
                    class="mt-1 block w-full rounded-md border-gray-300 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
            </label>
            <label class="w-20 text-xs text-gray-600 dark:text-gray-300">
                Copie
                <input type="number" min="1" max="65535" value="1" required data-loan-qty
                    class="mt-1 block w-full rounded-md border-gray-300 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
            </label>
            <button type="button" data-gap-loan data-card="{{ $card->id }}"
                class="rounded-md bg-teal-600 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-700 disabled:opacity-50">
                Segna prestito
            </button>
        </div>
    @endif
</div>
