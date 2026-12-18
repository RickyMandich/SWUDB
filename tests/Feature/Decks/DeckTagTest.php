<?php

use App\Models\Deck;
use App\Models\Tag;
use App\Models\User;

/**
 * Saves the settings form of a deck with the given tags
 * Salva le impostazioni di un mazzo con i tag indicati
 */
function saveSettings(User $user, Deck $deck, array $tags = [], ?string $newTags = null)
{
    return test()->actingAs($user)->patch(route('decks.update', [$user->name, $deck->name]), [
        'name' => $deck->name,
        'format' => 'premier',
        'is_public' => 1,
        'tags' => $tags,
        'new_tags' => $newTags,
    ]);
}

test('the default tags exist', function () {
    expect(Tag::where('is_default', true)->orderBy('name')->pluck('name')->all())->toBe(['Aggro', 'Budget', 'Control', 'Meta']);
});

test('tags are saved on every version of the deck', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $v1 = makeDeck($user, [], ['name' => 'sabine']);
    $v2 = makeDeck($user, [], ['name' => 'sabine', 'version' => 2, 'previous_version_id' => $v1->id]);
    $aggro = Tag::where('slug', 'aggro')->value('id');

    saveSettings($user, $v2, [$aggro])->assertSessionHasNoErrors();

    expect($v1->tags()->pluck('tags.id')->all())->toBe([$aggro])
        ->and($v2->tags()->pluck('tags.id')->all())->toBe([$aggro]);
});

test('a custom tag is created once, whatever its case, and a default name reuses the default tag', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = makeDeck($user, [], ['name' => 'sabine']);

    saveSettings($user, $deck, [], 'Mio tag, mio TAG,  aggro ')->assertSessionHasNoErrors();

    expect(Tag::where('slug', 'mio tag')->count())->toBe(1)
        ->and(Tag::where('slug', 'aggro')->count())->toBe(1)
        ->and($deck->tags()->orderBy('slug')->pluck('name')->all())->toBe(['Aggro', 'Mio tag']);
});

test('a deck cannot have more than five tags', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = makeDeck($user, [], ['name' => 'sabine']);

    saveSettings($user, $deck, Tag::where('is_default', true)->pluck('id')->all(), 'uno, due')
        ->assertSessionHasErrorsIn('settings', 'tags');

    expect($deck->tags()->count())->toBe(0)
        ->and(Tag::where('is_default', false)->count())->toBe(0);
});

test('a new tag must have from 2 to 30 characters', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = makeDeck($user, [], ['name' => 'sabine']);

    saveSettings($user, $deck, [], 'x')->assertSessionHasErrorsIn('settings', 'new_tags');
    saveSettings($user, $deck, [], str_repeat('a', 31))->assertSessionHasErrorsIn('settings', 'new_tags');

    expect(Tag::where('is_default', false)->count())->toBe(0);
});

test('a custom tag disappears when no deck uses it any more', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $deck = makeDeck($user, [], ['name' => 'sabine']);

    saveSettings($user, $deck, [], 'solo mio');
    expect(Tag::where('slug', 'solo mio')->exists())->toBeTrue();

    saveSettings($user, $deck, []);
    expect(Tag::where('slug', 'solo mio')->exists())->toBeFalse()
        ->and(Tag::where('is_default', true)->count())->toBe(4);
});

test('a new version and a copy keep the tags', function () {
    $owner = User::factory()->create(['name' => 'alice']);
    $other = User::factory()->create(['name' => 'bob']);
    $deck = makeDeck($owner, [[makeCard(), 1]], ['name' => 'sabine']);
    $meta = Tag::where('slug', 'meta')->value('id');
    $deck->tags()->sync([$meta]);

    $this->actingAs($owner)->post(route('decks.create-version', [$owner->name, 'sabine']))->assertRedirect();
    expect(Deck::where('version', 2)->sole()->tags()->pluck('tags.id')->all())->toBe([$meta]);

    $this->actingAs($other)->post(route('decks.copy', [$owner->name, 'sabine']))->assertRedirect();
    expect(Deck::where('user_id', $other->id)->sole()->tags()->pluck('tags.id')->all())->toBe([$meta]);
});

test('the list shows the tags and filters by tag', function () {
    $user = User::factory()->create(['name' => 'alice']);
    $aggroDeck = makeDeck($user, [], ['name' => 'veloce']);
    makeDeck($user, [], ['name' => 'lento']);
    $aggro = Tag::where('slug', 'aggro')->value('id');
    $aggroDeck->tags()->sync([$aggro]);

    $this->get(route('decks.index'))->assertOk()->assertSee('veloce')->assertSee('lento')->assertSee('Aggro');
    $this->get(route('decks.index', ['tag' => $aggro]))->assertOk()->assertSee('veloce')->assertDontSee('lento');
});

test('the tags typed on a private deck are not offered to other people', function () {
    $owner = User::factory()->create(['name' => 'alice']);
    $private = makeDeck($owner, [], ['name' => 'segreto', 'is_public' => false]);
    $tag = Tag::create(['name' => 'nascosto', 'slug' => 'nascosto']);
    $private->tags()->sync([$tag->id]);

    $this->get(route('decks.index'))->assertOk()->assertDontSee('nascosto');
    $this->actingAs($owner)->get(route('decks.index'))->assertOk()->assertSee('nascosto');
});
