{{-- Riquadro "Condividi" di un mazzo pubblico: il link punta sempre all'ultima versione (piano 40) --}}
@props(['deck'])
@php
    $url = route('decks.show', [$deck->user->name, $deck->name]);
    $text = $deck->name . ' · mazzo ' . $deck->format->label() . ' di ' . $deck->user->name;
    $encodedUrl = rawurlencode($url);
    $encodedText = rawurlencode($text);
@endphp
<div class="flex flex-wrap items-center gap-2"
    x-data="{
        url: @js($url),
        text: @js($text),
        canShare: !!navigator.share,
        copied: false,
        share() { navigator.share({ title: this.text, url: this.url }).catch(() => {}); },
        async copy() {
            try {
                await navigator.clipboard.writeText(this.url);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            } catch (e) {
                window.prompt('Copia il link:', this.url);
            }
        },
    }">
    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Condividi</span>
    <x-secondary-button type="button" x-show="canShare" x-cloak @click="share()">Condividi…</x-secondary-button>
    <x-secondary-button type="button" @click="copy()"><span x-text="copied ? 'Link copiato' : 'Copia link'">Copia link</span></x-secondary-button>
    <a href="https://t.me/share/url?url={{ $encodedUrl }}&text={{ $encodedText }}" target="_blank" rel="noopener noreferrer">
        <x-secondary-button type="button">Telegram</x-secondary-button>
    </a>
    <a href="https://wa.me/?text={{ rawurlencode($text . ' ' . $url) }}" target="_blank" rel="noopener noreferrer">
        <x-secondary-button type="button">WhatsApp</x-secondary-button>
    </a>
    <a href="https://x.com/intent/post?url={{ $encodedUrl }}&text={{ $encodedText }}" target="_blank" rel="noopener noreferrer">
        <x-secondary-button type="button">X</x-secondary-button>
    </a>
</div>
