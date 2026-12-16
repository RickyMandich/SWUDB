# Piano 35 — Desideri dalla collezione

Richiede il piano 34.

## Analisi (in parole semplici)

Mentre si aggiorna la collezione si vuole segnare anche cosa manca, senza aprire ogni scheda. Ogni carta di
`/collezione` mostra "Desiderate: N" con `−` e `+`. Il desiderio vale per la carta originale: nella vista "Tutte"
le varianti della stessa carta mostrano lo stesso numero.

## Passi

### 1. `CollectionController::index`
Dopo la paginazione:

```php
$baseIds = $cards->getCollection()->map(fn (Card $card) => $card->original_card_id ?? $card->id)->unique()->values();
$wishes = $request->user()->wishlistCards()->whereIn('card_id', $baseIds)->pluck('quantity', 'card_id');
```
e passare `wishes` alla vista.

### 2. `resources/views/collection/index.blade.php`
Nel riquadro sotto ogni carta, dopo l'input delle copie (`$baseId = $card->original_card_id ?? $card->id`):

```blade
<div class="mt-2 flex items-center justify-center gap-3 text-sm text-gray-800 dark:text-gray-100">
    <button type="button" data-wish data-card="{{ $baseId }}" data-delta="-1" aria-label="Togli un desiderio"
        class="rounded-md border border-gray-300 px-2 py-1 font-semibold dark:border-gray-600">−</button>
    <span>Desiderate: <strong data-wish-count="{{ $baseId }}">{{ $wishes[$baseId] ?? 0 }}</strong></span>
    <button type="button" data-wish data-card="{{ $baseId }}" data-delta="1" aria-label="Desidera una copia in più"
        class="rounded-md border border-gray-300 px-2 py-1 font-semibold dark:border-gray-600">+</button>
</div>
```

Nello script:
- funzione `showWish(cardId, quantity)` che aggiorna tutti gli elementi `data-wish-count` di quella carta;
- click su `[data-wish]`: `PATCH` a `route('wishlist.adjust')` con `card_id` e `delta`, poi `showWish()` con la
  `quantity` della risposta (senza ricaricare la pagina);
- nel salvataggio delle copie leggere la risposta e, se `wishlist_quantity` non è `null`, chiamare `showWish()`
  (serve l'id originale: aggiungere `data-base="{{ $baseId }}"` all'input).

Nell'header aggiungere il link "Lista desideri" accanto a "Completamento dei set".

### 3. Test (`tests/Feature/Collection/CollectionTest.php`)
La pagina mostra le copie desiderate dell'utente e non quelle di un altro; una variante mostra il desiderio
dell'originale.

### 4. Chiusura
`composer test`, prova a mano da telefono, README, `todo.md`, rinomina in
`implementationPlan-V-35-wishlistDaCollezione.md`.
