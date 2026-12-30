<?php

use App\Models\CustomToken;
use App\Models\User;
use App\Services\CustomTokenImage;
use App\Services\ProxySheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

test('a user uploads a token with the card ratio, saved at print size', function (int $width, int $height, int $savedWidth, int $savedHeight) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tokens.store'), ['name' => 'Droide', 'image' => UploadedFile::fake()->image('t.png', $width, $height)])
        ->assertRedirect(route('tokens.index'))->assertSessionHasNoErrors();

    $token = $user->customTokens()->sole();
    Storage::disk('public')->assertExists($token->image_path);
    [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($token->image_path));
    expect([$w, $h])->toBe([$savedWidth, $savedHeight])
        ->and($token->image_path)->toStartWith("tokens/{$user->id}/");

    $this->get(route('tokens.index'))->assertOk()->assertSee('Droide');
})->with([
    'portrait' => [630, 880, CustomTokenImage::SHORT_SIDE, CustomTokenImage::LONG_SIDE],
    'landscape' => [880, 630, CustomTokenImage::LONG_SIDE, CustomTokenImage::SHORT_SIDE],
    'site card size' => [300, 419, CustomTokenImage::SHORT_SIDE, CustomTokenImage::LONG_SIDE],
]);

test('images with the wrong ratio or too small are refused', function (int $width, int $height) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tokens.store'), ['name' => 'Droide', 'image' => UploadedFile::fake()->image('t.png', $width, $height)])
        ->assertSessionHasErrors('image');

    expect(CustomToken::count())->toBe(0);
})->with(['square' => [600, 600], 'too tall' => [500, 1000], 'too small' => [126, 176], 'too big' => [3150, 4400]]);

test('the number of tokens per user is limited', function () {
    $user = User::factory()->create();
    foreach (range(1, CustomToken::MAX_PER_USER) as $i) {
        $user->customTokens()->create(['name' => "T{$i}", 'image_path' => "tokens/{$user->id}/{$i}.jpg"]);
    }

    $this->actingAs($user)->post(route('tokens.store'), ['name' => 'Uno di troppo', 'image' => UploadedFile::fake()->image('t.png', 630, 880)])
        ->assertSessionHasErrors('image');

    expect($user->customTokens()->count())->toBe(CustomToken::MAX_PER_USER);
});

test('tokens are private: only the owner lists and deletes them', function () {
    [$owner, $other] = User::factory()->count(2)->create();
    Storage::disk('public')->put('tokens/x.jpg', 'x');
    $token = $owner->customTokens()->create(['name' => 'Segreto', 'image_path' => 'tokens/x.jpg']);

    $this->actingAs($other)->get(route('tokens.index'))->assertOk()->assertDontSee('Segreto');
    $this->delete(route('tokens.destroy', $token))->assertForbidden();
    expect((new ProxySheet)->tokens($other))->toBeEmpty();

    $this->actingAs($owner)->delete(route('tokens.destroy', $token))->assertRedirect(route('tokens.index'));
    expect(CustomToken::count())->toBe(0);
    Storage::disk('public')->assertMissing('tokens/x.jpg');
});

test('guests cannot open the token page', function () {
    $this->get(route('tokens.index'))->assertRedirect(route('login'));
});

test('deleting a user removes the token files', function () {
    $user = User::factory()->create();
    Storage::disk('public')->put("tokens/{$user->id}/a.jpg", 'x');

    $user->delete();

    Storage::disk('public')->assertMissing("tokens/{$user->id}/a.jpg");
});

test('the print list has official tokens once, never deck cards, plus the own ones', function () {
    $user = User::factory()->create();
    makeCard(['name' => 'Soldato', 'type' => 'Unità']);
    makeCard(['name' => 'Droide da battaglia', 'type' => 'Unità Segnalino', 'front_art_path' => 'cards/SOR/900-front.png']);
    makeCard(['name' => 'Droide da battaglia', 'type' => 'Unità Segnalino', 'front_art_path' => 'cards/JTL/900-front.png', 'expansion' => 'JTL']);
    $user->customTokens()->create(['name' => 'Il mio', 'image_path' => "tokens/{$user->id}/a.jpg"]);

    expect(array_column((new ProxySheet)->tokens($user), 'name'))->toBe(['Il mio', 'Droide da battaglia']);
});

test('the gap page can buy all the missing copies at once', function () {
    $user = User::factory()->create();
    $card = makeCard();
    $deck = makeDeck($user, [[$card, 3]]);

    $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]))
        ->assertOk()->assertSee('Comprate tutte (+3)')->assertSee('data-quantity="3"', false);

    $this->postJson(route('collection.add'), ['card_id' => $card->id, 'quantity' => 3])->assertOk()->assertJson(['quantity' => 3]);
    $this->get(route('decks.gap', [$user->name, $deck->name]))->assertDontSee('Comprate tutte');
});

test('the gap page offers the proxy PDF with the card images and the tokens', function () {
    $user = User::factory()->create();
    $card = makeCard(['name' => 'Leader mancante', 'type' => 'Leader', 'front_art_path' => 'cards/SOR/1-front.png', 'back_art_path' => 'cards/SOR/1-back.png']);
    $deck = makeDeck($user, [[$card, 1]]);
    $user->customTokens()->create(['name' => 'Il mio token', 'image_path' => "tokens/{$user->id}/a.jpg"]);

    $response = $this->actingAs($user)->get(route('decks.gap', [$user->name, $deck->name]))
        ->assertOk()->assertSee('Stampa proxy')->assertSee('Scarica PDF');

    expect($response->viewData('exportRows')[0]['images'])->toHaveCount(2)
        ->and(array_column($response->viewData('printTokens'), 'name'))->toBe(['Il mio token']);
});
