<?php

namespace App\Services\Cardmarket;

/**
 * Pairs our printings with Cardmarket products. The Cardmarket catalogue only gives the English name and a numeric
 * expansion id (no card number, no variant), so the pairing is: same name, expansion compatible with our set, then
 * creation order of the products against the order of our card numbers.
 *
 * Abbina le nostre stampe ai prodotti Cardmarket. Il catalogo Cardmarket dà solo il nome inglese e un id numerico
 * dell'espansione (niente numero di carta né variante), quindi l'abbinamento è: stesso nome, espansione compatibile
 * col nostro set, poi ordine di creazione dei prodotti contro l'ordine dei nostri numeri.
 *
 * Plain PHP on purpose: no Laravel, so it can be tried on the real files on its own.
 */
class CardmarketMatcher
{
    /** Unico prodotto possibile / only one possible product */
    public const CERTAIN = 'auto';

    /** Scelto per ordine tra più prodotti con lo stesso nome, da controllare / picked by order, to be checked */
    public const GUESS = 'guess';

    public const NORMAL = 'normal';

    public const FOIL = 'foil';

    /**
     * Comparable form of a card name: "Title, Subtitle", lowercase, no accents nor punctuation.
     * Cardmarket joins the two faces or a card and its token with "//" and appends "Token" to tokens.
     * Forma confrontabile di un nome: "Titolo, Sottotitolo", minuscolo, senza accenti né punteggiatura.
     * Cardmarket unisce con "//" le due facce (o carta e segnalino) e aggiunge "Token" ai segnalini.
     */
    public static function nameKey(string $name): string
    {
        if (str_contains($name, '//')) {
            [$left, $right] = array_map('trim', explode('//', $name, 2));
            $name = str_contains($right, ',') ? $left.','.explode(',', $right, 2)[1] : $left;
        }

        $name = strtr($name, [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'Î' => 'i', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'É' => 'e', 'ñ' => 'n', 'ç' => 'c',
        ]);
        $name = preg_replace('/[^a-z0-9 ]/', '', strtolower($name));
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return preg_replace('/ token$/', '', $name);
    }

    /** Foil column of the price guide for this variant slug / la variante va letta dalla colonna foil */
    public static function isFoil(?string $variantCode): bool
    {
        return (bool) preg_match('/foil|showcase|serialized/', strtolower((string) $variantCode));
    }

    /**
     * Which versions a product is ("normal", "foil"). Sales averages decide; only for products never sold the lowest
     * offer is used, because Cardmarket fills `low` also on the column of a version that does not exist.
     * Quali versioni è un prodotto. Decidono le medie di vendita; solo per i prodotti mai venduti si guarda l'offerta
     * più bassa, perché Cardmarket compila `low` anche nella colonna di una versione che non esiste.
     *
     * @param  array<string, mixed>  $guide  riga del price guide
     * @return list<string>
     */
    public static function finishes(array $guide): array
    {
        foreach ([['avg', 'avg1', 'avg7', 'avg30'], ['low']] as $keys) {
            $has = fn (string $suffix): bool => (bool) array_filter($keys, fn (string $key) => (float) ($guide[$key.$suffix] ?? 0) > 0);
            $found = array_values(array_filter([$has('') ? self::NORMAL : null, $has('-foil') ? self::FOIL : null]));
            if ($found !== []) {
                return $found;
            }
        }

        return [];
    }

    /**
     * Cardmarket expansions usable for each of our set codes. A set nobody declares is assigned to the expansions
     * that contain most of its names (all its pairings are then only guesses).
     * Espansioni Cardmarket utilizzabili per ogni nostro set. Un set che nessuna dichiara va alle espansioni che
     * contengono la maggior parte dei suoi nomi (i suoi abbinamenti sono allora solo dedotti).
     *
     * @param  list<array{id: string, set: string, name: string}>  $cards
     * @param  list<array{id: int, expansion: int, name: string}>  $products
     * @param  array<int, list<string>>  $declared  idExpansion => nostri codici set
     * @return array{0: array<string, array<int, int>>, 1: array<string, true>} [set => [idExpansion => priorità del set in quell'espansione], set dedotti]
     */
    public static function expansionsBySet(array $cards, array $products, array $declared): array
    {
        $bySet = [];
        foreach ($declared as $expansion => $sets) {
            foreach (array_values($sets) as $priority => $set) {
                $bySet[$set][$expansion] = $priority;
            }
        }

        $expansionNames = [];
        foreach ($products as $product) {
            $expansionNames[$product['expansion']][$product['name']] = true;
        }

        $setNames = [];
        foreach ($cards as $card) {
            if (! isset($bySet[$card['set']])) {
                $setNames[$card['set']][$card['name']] = true;
            }
        }

        $guessed = [];
        foreach ($setNames as $set => $names) {
            $coverage = array_map(fn (array $known) => count(array_intersect_key($names, $known)) / count($names), $expansionNames);
            $best = $coverage === [] ? 0 : max($coverage);
            if ($best < 0.6) {
                continue;
            }
            foreach ($coverage as $expansion => $share) {
                if ($share === $best) {
                    $bySet[$set][$expansion] = 0;
                }
            }
            $guessed[$set] = true;
        }

        return [$bySet, $guessed];
    }

    /**
     * @param  list<array{id: string, set: string, number: int, name: string, foil: bool}>  $cards  `name` è già passato da nameKey()
     * @param  list<array{id: int, expansion: int, name: string, finishes: list<string>}>  $products
     * @param  array<int, list<string>>  $declared
     * @param  array<string, true>  $taken  "idProduct|finish" già assegnati a mano, da non riusare
     * @return array<string, array{product_id: int, finish: string, status: string}> per id carta; le carte non abbinate mancano
     */
    public function match(array $cards, array $products, array $declared, array $taken = []): array
    {
        [$bySet, $guessedSets] = self::expansionsBySet($cards, $products, $declared);

        $productsByName = [];
        foreach ($products as $product) {
            $productsByName[$product['name']][] = $product;
        }

        // gruppi: carte con lo stesso nome che possono attingere alle stesse espansioni
        $groups = [];
        foreach ($cards as $card) {
            $expansions = $bySet[$card['set']] ?? [];
            if ($expansions === [] || ! isset($productsByName[$card['name']])) {
                continue;
            }
            $ids = array_keys($expansions);
            sort($ids);
            $groups[implode(',', $ids).'|'.$card['name']][] = $card + ['priority' => min($expansions)];
        }

        // prima i gruppi con meno scelta: un set "puro" non si fa soffiare il prodotto da un'espansione mista
        uksort($groups, fn (string $a, string $b) => [substr_count(strtok($a, '|'), ','), $a] <=> [substr_count(strtok($b, '|'), ','), $b]);

        $used = $taken;
        $matches = [];

        foreach ($groups as $key => $group) {
            [$ids, $name] = explode('|', $key, 2);
            $ids = array_map('intval', explode(',', $ids));
            $candidates = array_values(array_filter($productsByName[$name], fn (array $p) => in_array($p['expansion'], $ids, true)));
            usort($candidates, fn (array $a, array $b) => [$a['expansion'], $a['id']] <=> [$b['expansion'], $b['id']]);
            usort($group, fn (array $a, array $b) => [$a['priority'], $a['set'], $a['number']] <=> [$b['priority'], $b['set'], $b['number']]);

            // prima le foil: una Showcase (solo foil per noi) spesso ha valori anche nella colonna normale
            foreach ([self::FOIL, self::NORMAL] as $finish) {
                $wanted = array_values(array_filter($group, fn (array $c) => $c['foil'] === ($finish === self::FOIL)));
                $free = array_values(array_filter($candidates, fn (array $p) => in_array($finish, $p['finishes'], true) && ! isset($used["{$p['id']}|{$finish}"])));
                if (count($free) > count($wanted)) {
                    // conteggio che non torna: si tolgono i prodotti già presi dall'altra versione
                    $other = $finish === self::FOIL ? self::NORMAL : self::FOIL;
                    $free = array_values(array_filter($free, fn (array $p) => ! isset($used["{$p['id']}|{$other}"])));
                }
                $matches += $this->zip($wanted, $free, $finish, $guessedSets, $used);
            }

            // carte "non foil" il cui unico prezzo sta nella colonna foil (molte promo), e viceversa
            foreach ([[self::NORMAL, self::FOIL], [self::FOIL, self::NORMAL]] as [$own, $other]) {
                $wanted = array_values(array_filter($group, fn (array $c) => $c['foil'] === ($own === self::FOIL) && ! isset($matches[$c['id']])));
                $free = array_values(array_filter($candidates, fn (array $p) => $p['finishes'] === [$other] && ! isset($used["{$p['id']}|{$other}"])));
                $matches += $this->zip($wanted, $free, $other, $guessedSets, $used);
            }
        }

        return $matches;
    }

    /** Pairs one to one only when the two lists are equally long / abbina uno a uno solo se le liste sono lunghe uguali */
    private function zip(array $cards, array $products, string $finish, array $guessedSets, array &$used): array
    {
        if ($cards === [] || count($cards) !== count($products)) {
            return [];
        }

        $matches = [];
        foreach ($cards as $i => $card) {
            $certain = count($cards) === 1 && ! isset($guessedSets[$card['set']]);
            $matches[$card['id']] = ['product_id' => $products[$i]['id'], 'finish' => $finish, 'status' => $certain ? self::CERTAIN : self::GUESS];
            $used["{$products[$i]['id']}|{$finish}"] = true;
        }

        return $matches;
    }
}
