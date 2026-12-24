<?php

use App\Enums\DeckFormat;
use App\Models\Deck;
use App\Models\User;
use App\Services\DeckImporter;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => config(['app.url' => 'https://unlimiteddb.test']));

/** Mazzo "sorgente" di un altro utente e la copia importata da link */
function linkedCopy(array $sourceAttributes = []): array
{
    $author = User::factory()->create(['name' => 'autore']);
    $owner = User::factory()->create(['name' => 'io']);
    $card = makeCard();
    $source = makeDeck($author, [[$card, 2]], $sourceAttributes + ['name' => 'Mio Mazzo']);

    $result = (new DeckImporter)->fromUrl('https://unlimiteddb.test/mazzo/autore/Mio%20Mazzo', $owner, 'Copia', DeckFormat::Premier);

    return [$result['deck'], $source, $owner, $card, $result];
}

function quantitiesOf(Deck $deck): array
{
    return $deck->cards()->get()->mapWithKeys(fn ($c) => [$c->id => (int) $c->pivot->quantity])->all();
}

test('il link di un mazzo del sito crea una copia collegata, senza richieste http', function () {
    Http::fake();
    [$deck, $source, , $card] = linkedCopy();

    expect(quantitiesOf($deck))->toBe([$card->id => 2])
        ->and($deck->source_deck_id)->toBe($source->id)
        ->and($deck->source_url)->toBe('https://unlimiteddb.test/mazzo/autore/Mio%20Mazzo');
    Http::assertNothingSent();
});

test('un mazzo privato di un altro non si importa', function () {
    [$deck, , , , $result] = linkedCopy(['is_public' => false]);

    expect($deck)->toBeNull()->and($result['error'])->toBe('Mazzo di origine non trovato o non visibile.');
});

test('aggiornare senza modifiche non crea versioni', function () {
    [$deck, , $owner] = linkedCopy();

    $this->actingAs($owner)->post(route('decks.refresh', ['io', 'Copia']))
        ->assertSessionHas('status', 'Il mazzo è già allineato alla sorgente.');

    expect($deck->versionChain()->count())->toBe(1);
});

test('aggiornare con modifiche crea una nuova versione dall\'ultima versione della sorgente', function () {
    [$deck, $source, $owner, $card] = linkedCopy();
    $added = makeCard();
    $next = $source->createNextVersion();
    $next->cards()->attach($added->id, ['quantity' => 3]);

    $this->actingAs($owner)->post(route('decks.refresh', ['io', 'Copia']))
        ->assertSessionHas('status', 'Mazzo aggiornato: creata la versione v2.');

    $latest = $deck->versionChain()->latest('version')->first();
    expect(quantitiesOf($latest))->toEqualCanonicalizing([$card->id => 2, $added->id => 3])
        ->and(quantitiesOf($deck))->toBe([$card->id => 2])
        ->and($latest->source_deck_id)->toBe($source->id);
});

test('se la sorgente diventa privata o sparisce l\'aggiornamento avvisa e non tocca il mazzo', function () {
    [$deck, $source, $owner] = linkedCopy();
    $source->update(['is_public' => false]);

    $this->actingAs($owner)->post(route('decks.refresh', ['io', 'Copia']))->assertSessionHas('refresh-error');

    $source->delete();

    $this->actingAs($owner)->post(route('decks.refresh', ['io', 'Copia']))->assertSessionHas('refresh-error');
    expect($deck->versionChain()->count())->toBe(1);
});

test('un link esterno si riscarica all\'aggiornamento', function () {
    $this->app->bind(DeckImporter::class, fn () => new class extends DeckImporter
    {
        protected function isPublicHost(string $host): bool
        {
            return true;
        }
    });
    $owner = User::factory()->create(['name' => 'io']);
    $card = makeCard();
    $body = fn (int $count) => ['deck' => [['id' => "{$card->expansion}_{$card->number}", 'count' => $count]]];
    Http::fakeSequence()->push($body(1))->push($body(3));

    $deck = app(DeckImporter::class)->fromUrl('https://esempio.test/mazzo.json', $owner, 'Esterno', DeckFormat::Premier)['deck'];
    $this->actingAs($owner)->post(route('decks.refresh', ['io', 'Esterno']));

    expect(quantitiesOf($deck->versionChain()->latest('version')->first()))->toBe([$card->id => 3]);
});

test('solo il proprietario può aggiornare', function () {
    linkedCopy();

    $this->actingAs(User::factory()->create())->post(route('decks.refresh', ['io', 'Copia']))->assertForbidden();
});

test('la copia porta il collegamento solo se richiesto e solo dal proprio mazzo', function () {
    [$deck, , $owner] = linkedCopy();

    $this->actingAs($owner)->post(route('decks.copy', ['io', 'Copia']))->assertRedirect();
    $this->actingAs($owner)->post(route('decks.copy', ['io', 'Copia']), ['with_source' => 1])->assertRedirect();
    $other = User::factory()->create();
    $deck->update(['is_public' => true]); // la copia collegata nasce privata
    $this->actingAs($other)->post(route('decks.copy', ['io', 'Copia']), ['with_source' => 1])->assertRedirect();

    expect(Deck::where('name', 'copia di Copia')->where('user_id', $owner->id)->value('source_url'))->toBeNull()
        ->and(Deck::where('name', 'copia di Copia (2)')->value('source_url'))->toBe($deck->source_url)
        ->and(Deck::where('user_id', $other->id)->value('source_url'))->toBeNull();
});

test('le pagine del mazzo collegato mostrano il pulsante di aggiornamento', function () {
    [, , $owner] = linkedCopy();

    $this->actingAs($owner)->get(route('decks.edit', ['io', 'Copia']))->assertOk()->assertSee('Aggiorna dal link');
    $this->actingAs($owner)->get(route('decks.show', ['io', 'Copia']))->assertOk()
        ->assertSee('Aggiorna dal link')->assertSee('Copia anche il collegamento');
});

test('senza nome la copia da link prende il nome del mazzo di origine, anche se già usato', function () {
    [, , $owner] = linkedCopy();
    $import = fn () => $this->actingAs($owner)->post(route('decks.import.store'), [
        'name' => '',
        'format' => 'premier',
        'url' => 'https://unlimiteddb.test/mazzo/autore/Mio%20Mazzo',
    ]);

    $import()->assertRedirect(route('decks.edit', ['io', 'Mio Mazzo']));
    $import()->assertRedirect(route('decks.edit', ['io', 'Mio Mazzo (2)']));
});
