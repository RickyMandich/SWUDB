{{-- Da dove vengono i prezzi e di quando sono; non compare finché non ne è stato importato nessuno --}}
@php($pricedAt = \App\Models\CardPrice::where('source', \App\Models\CardPrice::SOURCE)->max('priced_at'))
@if ($pricedAt)
    <p {{ $attributes->merge(['class' => 'text-xs text-gray-500 dark:text-gray-400']) }}>
        Prezzi: media delle vendite degli ultimi 7 giorni su <a class="underline" target="_blank" rel="noopener"
            href="https://www.cardmarket.com/it/StarWarsUnlimited">Cardmarket</a>, listino del
        {{ \Illuminate\Support\Carbon::parse($pricedAt)->format('d/m/Y') }}. Sono indicativi.
    </p>
@endif
