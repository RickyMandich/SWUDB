<?php

namespace App\Services;

/**
 * Translates one printing of the official card database API (back.starwarsunlimited.com) into the flat fields the importer saves.
 * Traduce una stampa dell'API ufficiale (back.starwarsunlimited.com) nei campi piatti che l'import salva.
 * Plain PHP on purpose: no Laravel, so it can be tried on a JSON sample on its own.
 */
class SwuCardMapper
{
    /**
     * Zero-padded 10 digit UID ("694894752" → "0694894752"), null when the value is not a UID
     * UID riempito a 10 cifre con zeri a sinistra, null se il valore non è un UID
     */
    public static function uid(mixed $value): ?string
    {
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (! is_string($value) || ! preg_match('/^\d{1,10}$/', $value)) {
            return null;
        }

        return str_pad($value, 10, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $doc  una stampa (elemento di leaders.docs, bases.docs o other.docs)
     * @return array<string, mixed>
     */
    public function map(array $doc): array
    {
        $card = $doc['card'] ?? [];
        $swuId = (string) ($doc['id'] ?? '');

        return [
            'swu_id' => $swuId !== '' ? $swuId : null,
            // le stampe uscite dopo la chiusura della vecchia API non hanno legacyUid: ripiego sulla coda dell'id nuovo
            // (10 caratteri come un UID, così l'id della variante resta entro i 20 caratteri di cards.id)
            'cid' => self::uid($doc['legacyUid'] ?? null) ?? ($swuId !== '' ? substr($swuId, -10) : null),
            'printing' => $doc['printingType']['slug'] ?? null,
            'number' => $doc['cardNumber'] ?? null,
            'name' => $card['title'] ?? null,
            'title' => $this->nonEmpty($card['subtitle'] ?? null),
            'unique_card' => (bool) ($card['unique'] ?? false),
            'type' => $card['types'][0]['name'] ?? null,
            'rarity' => $doc['rarity']['name'] ?? null,
            'arena' => $card['arenas'][0]['name'] ?? null,
            'cost' => $card['cost'] ?? null,
            'health' => $card['hp'] ?? null,
            'power' => $card['power'] ?? null,
            'text' => $this->text($card),
            'deploy_text' => $this->nonEmpty($card['reverse']['abilityTextOriginalHtml'] ?? null),
            'artist' => $this->nonEmpty($doc['artist']['name'] ?? $card['defaultCardPrinting']['artist']['name'] ?? null),
            'set' => [
                'code' => $doc['set']['code'] ?? null,
                'name' => $doc['set']['name'] ?? null,
                'release_date' => isset($doc['set']['releaseDate']) ? substr($doc['set']['releaseDate'], 0, 10) : null,
            ],
            'variant_type' => $doc['variantType']['name'] ?? null,
            'variant_code' => $doc['variantType']['slug'] ?? null,
            'has_foil' => (bool) ($doc['hasFoil'] ?? false),
            'original_uids' => array_values(array_unique(array_filter([
                self::uid($card['defaultCardPrinting']['legacyUid'] ?? null),
                self::uid($card['cardUID'] ?? null),
            ]))),
            'aspects' => array_values(array_map(
                fn (array $aspect) => ['name' => $aspect['name'], 'slug' => $aspect['slug'] ?? null],
                array_filter($card['aspects'] ?? [], fn ($aspect) => is_array($aspect) && isset($aspect['name'])),
            )),
            'traits' => array_values(array_filter(array_map(
                fn ($trait) => is_array($trait) ? trim((string) ($trait['name'] ?? '')) : '',
                $card['traits'] ?? [],
            ))),
            'front_url' => $this->imageUrl($doc['cardImage'] ?? null),
            'back_url' => $this->imageUrl($doc['reverse']['cardImage'] ?? null) ?? $this->guessedBackUrl($doc, $card),
        ];
    }

    /**
     * Ability text (clean HTML, without the payload-richtext wrapper) followed by the Epic Action, if any
     * Testo dell'abilità (HTML pulito, senza il contenitore payload-richtext) seguito dall'Azione Epica, se c'è
     */
    private function text(array $card): ?string
    {
        $ability = $this->nonEmpty($card['abilityTextOriginalHtml'] ?? null)
            ?? $this->unwrap($card['abilityText_html'] ?? null);
        $auxiliary = $this->nonEmpty($card['auxiliaryTextOriginalHtml'] ?? null)
            ?? $this->unwrap($card['auxiliaryText_html'] ?? null);

        return $this->nonEmpty(($ability ?? '').($auxiliary ?? ''));
    }

    private function unwrap(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        return $this->nonEmpty(preg_replace('#^\s*<div class="payload-richtext">(.*)</div>\s*$#s', '$1', $html));
    }

    private function nonEmpty(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /**
     * 400px WebP (about 38 KB) when available, otherwise the full PNG (about 1 MB)
     * WebP da 400 px (circa 38 KB) se c'è, altrimenti il PNG intero (circa 1 MB)
     */
    private function imageUrl(mixed $image): ?string
    {
        if (! is_array($image)) {
            return null;
        }

        return $this->nonEmpty($image['sizes']['w400']['url'] ?? null) ?? $this->nonEmpty($image['url'] ?? null);
    }

    /**
     * A leader whose back image is not linked yet (the API sends `reverse` without `cardImage`, e.g. SEC "DJ"): the CDN
     * already serves it, named like the front with `a`→`b` and the `L` of the code → `N` (0003a_..RBVLX.. → 0003b_..RBVNX..)
     * Leader il cui retro non è ancora collegato (l'API manda `reverse` senza `cardImage`, es. SEC "DJ"): il CDN lo serve
     * già, con lo stesso nome del fronte con `a`→`b` e la `L` del codice → `N`
     */
    private function guessedBackUrl(array $doc, array $card): ?string
    {
        if (empty($doc['reverse']) || empty($card['reverse'])) {
            return null;
        }

        $front = $doc['cardImage']['url'] ?? null;
        if (! is_string($front)) {
            return null;
        }

        $back = preg_replace('#/(\d+)a_([A-Z0-9]+_[A-Z]{3})L([A-Z])_#', '/$1b_$2N$3_', $front, 1, $count);

        return $count === 1 ? $back : null;
    }
}
