{{-- PDF delle proxy (piano 53). Il PDF si compone nel browser: resources/js/proxy-print.js e proxy-pdf.js --}}
@php
    $checkbox = 'rounded border-gray-300 dark:border-gray-600 dark:bg-gray-900';
@endphp
<div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800"
    x-data="proxyPrint({{ \Illuminate\Support\Js::from($exportRows) }}, {{ \Illuminate\Support\Js::from($printTokens) }}, {{ \Illuminate\Support\Js::from($rarities) }}, {{ \Illuminate\Support\Js::from($fileName) }})">
    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Stampa proxy</h3>
    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
        PDF in formato A4, 9 carte per foglio a grandezza reale (63×88 mm): stampalo al 100%, senza "adatta alla pagina".
        Le carte a due facce escono come due carte, da mettere schiena contro schiena.
    </p>

    @if (count($exportRows) > 0)
        <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-700 dark:text-gray-200">
            <label class="inline-flex items-center gap-2">
                <input type="checkbox" x-model="includeProxy" class="{{ $checkbox }}">
                Includi quelle di cui ho già una proxy
            </label>
            <label class="inline-flex items-center gap-2">
                <input type="checkbox" x-model="includeLoaned" class="{{ $checkbox }}">
                Includi le copie coperte da prestiti
            </label>
            <label class="inline-flex items-center gap-2">
                <input type="checkbox" x-model="includeReserved" class="{{ $checkbox }}">
                Includi quelle impegnate in altri mazzi
            </label>
        </div>

        <fieldset class="mt-3">
            <legend class="text-xs text-gray-500 dark:text-gray-400">Rarità</legend>
            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-2 text-sm text-gray-700 dark:text-gray-200">
                @foreach ($rarities as $rarity)
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" value="{{ $rarity }}" x-model="selected" class="{{ $checkbox }}">
                        {{ $rarity }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <details class="mt-3 text-sm text-gray-700 dark:text-gray-200" x-show="leftOut.length > 0">
            <summary class="cursor-pointer font-medium">Aggiungi singole carte (<span x-text="leftOut.length"></span> fuori dai filtri)</summary>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Per ogni carta scegli quante copie stampare, anche se un filtro la esclude.
            </p>
            <div class="mt-2 flex flex-wrap gap-2">
                <x-secondary-button type="button" @click="addAll()">Aggiungi tutte</x-secondary-button>
                <x-secondary-button type="button" @click="manual = {}">Torna ai filtri</x-secondary-button>
            </div>
            <ul class="mt-2 max-h-80 divide-y divide-gray-200 overflow-y-auto dark:divide-gray-700">
                <template x-for="row in leftOut" :key="row.id">
                    <li class="flex flex-wrap items-center gap-3 py-1">
                        <span class="min-w-40 flex-1">
                            <span class="block" x-text="`${row.name}${row.title ? ' - ' + row.title : ''}`"></span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400"
                                x-text="`${row.expansion} ${row.number} · ${row.rarity} · ne mancano ${fullQuantity(row)}`"></span>
                        </span>
                        <input type="number" min="0" :max="fullQuantity(row)" inputmode="numeric" :value="printQuantity(row)"
                            @change="setQuantity(row, $event.target.value); $event.target.value = printQuantity(row)"
                            :aria-label="`Copie da stampare di ${row.name}`"
                            class="w-20 rounded-md border-gray-300 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                        <button type="button" @click="setQuantity(row, fullQuantity(row))"
                            :aria-label="`Tutte le copie di ${row.name}`"
                            class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            Tutte
                        </button>
                    </li>
                </template>
            </ul>
        </details>
    @else
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Non ti manca nessuna carta di questo mazzo: puoi comunque stampare segnalini e token.</p>
    @endif

    <details class="mt-3 text-sm text-gray-700 dark:text-gray-200">
        <summary class="cursor-pointer font-medium">Aggiungi segnalini e token</summary>
        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
            Scrivi quante copie vuoi di ognuno.
            <a href="{{ route('tokens.index') }}" class="underline">Carica i tuoi token</a>
        </p>
        @if (count($printTokens) === 0)
            <p class="mt-2 text-gray-500 dark:text-gray-400">Non ci sono ancora segnalini o token.</p>
        @else
            <ul class="mt-2 max-h-80 divide-y divide-gray-200 overflow-y-auto dark:divide-gray-700">
                <template x-for="token in tokens" :key="token.key">
                    <li class="flex items-center gap-3 py-1">
                        <img :src="token.images[0]" alt="" loading="lazy" class="h-12 w-12 shrink-0 object-contain">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate" x-text="token.name"></span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400" x-text="token.detail"></span>
                        </span>
                        <input type="number" min="0" max="99" inputmode="numeric" placeholder="0" x-model="tokenQty[token.key]"
                            :aria-label="`Copie di ${token.name}`"
                            class="w-20 rounded-md border-gray-300 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                    </li>
                </template>
            </ul>
        @endif
    </details>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <button type="button" @click="download()" :disabled="busy || images.length === 0"
            class="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">
            <span x-text="busy ? 'Preparo il PDF…' : 'Scarica PDF'"></span>
        </button>
        <span class="text-xs text-gray-500 dark:text-gray-400" x-text="`${images.length} carte · ${sheets} fogli`"></span>
        <span class="text-xs text-red-600 dark:text-red-400" x-text="error" role="alert"></span>
    </div>
    <p class="mt-2 text-xs text-amber-700 dark:text-amber-400" x-show="withoutImage.length > 0" x-cloak
        x-text="`Senza immagine, non entrano nel PDF: ${withoutImage.join(', ')}`"></p>
</div>
