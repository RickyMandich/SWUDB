{{-- resources/views/components/gap-loan-lines.blade.php --}}
{{-- Una riga per prestito di una carta: nome di chi ha prestato, copie e pulsante "Restituita" (elimina la riga). Il click lo gestisce lo script di decks/gap.blade.php (data-gap-return) --}}
@props(['lines'])
<ul class="space-y-1">
    @foreach ($lines as $loan)
        <li class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-gray-50 px-3 py-1.5 text-xs text-gray-700 dark:bg-gray-900 dark:text-gray-200">
            <span>{{ $loan->lender_name }} <span class="font-semibold">×{{ $loan->quantity }}</span></span>
            <button type="button" data-gap-return data-loan="{{ $loan->id }}"
                class="rounded-md border border-gray-300 px-3 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                Restituita
            </button>
        </li>
    @endforeach
</ul>
