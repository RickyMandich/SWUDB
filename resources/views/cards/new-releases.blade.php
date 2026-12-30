<x-app-layout title="Ultime uscite" description="Le carte aggiunte più di recente al catalogo di Star Wars: Unlimited.">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Ultime carte uscite
        </h2>
    </x-slot>

    <x-bladewind.alert showIcon="false" showCloseIcon="false">
        le date di uscita sono le date in cui le carte sono state caricate nel sito, non quando sono state rilasciate
        ufficialmente
    </x-bladewind.alert>

    <form action="{{ route('cards.new-releases') }}" method="GET" class="m-6 form-control">
        <x-bladewind.datepicker name="since" required="false" placeholder="Ultime carte uscite" fill_from_old="true"
            format="dd/mm/yyyy" week_starts="monday" size="big" class="shadow-sm"
            selected_value="{{ $since }}" min_date="{{ $firstRelease }}" max_date="{{ $lastRelease }}" />
        <x-bladewind.button can_submit="true" class="mx-auto">
            Cerca
        </x-bladewind.button>
    </form>

    <x-flash-message />

    <x-bladewind.alert showIcon="false" showCloseIcon="false">
        {{ $cards->total() }} carte divise in {{ $dates }} date trovate inserite dal {{ $since }} a
        oggi
    </x-bladewind.alert>
    @foreach ($groups as $date => $group)
        <div
            class="mx-auto grid max-w-7xl grid-cols-1 gap-4 border border-gray-200 rounded-lg bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:grid-cols-2 lg:grid-cols-3 m-4">
            <h3 class="col-span-full text-center">{{ $date === 'nd' ? 'Data non disponibile' : $date }}</h3>
            @foreach ($group as $card)
                <x-card :card="$card" />
            @endforeach
        </div>
    @endforeach

    <div class="mx-auto max-w-7xl px-4 py-6">
        <x-price-source class="mb-3" />
        {{ $cards->links() }}
    </div>
</x-app-layout>
