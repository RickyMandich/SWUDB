@props(['title', 'description' => null])

<x-app-layout :title="$title" :description="$description">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">{{ $title }}</h2>
    </x-slot>

    <div class="p-4">
        <article class="mx-auto max-w-3xl space-y-4 rounded-lg bg-white p-6 text-sm leading-relaxed text-gray-800 shadow-sm dark:bg-gray-800 dark:text-gray-200 [&_h3]:pt-2 [&_h3]:text-base [&_h3]:font-semibold [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6 [&_a]:underline">
            <p class="text-xs text-gray-500 dark:text-gray-400">Ultimo aggiornamento: {{ \Illuminate\Support\Carbon::parse(config('legal.updated_at'))->format('d/m/Y') }}</p>
            {{ $slot }}
        </article>
    </div>
</x-app-layout>
