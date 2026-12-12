<?php

use App\Models\Card;
use App\Models\CardLoan;
use App\Models\Deck;
use App\Models\Expansion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Creates a card, creating its expansion if needed
 * Crea una carta, creando l'espansione se serve
 */
function makeCard(array $attributes = []): Card
{
    static $number = 0;
    $expansion = $attributes['expansion'] ?? 'SOR';
    Expansion::firstOrCreate(['expansion' => $expansion], ['legal_date' => '2024-03-08', 'rotation' => '1']);

    $number++;

    return Card::create($attributes + [
        'expansion' => $expansion,
        'number' => $number,
        'cid' => "cid-{$expansion}-{$number}",
        'name' => "Carta {$number}",
        'type' => 'Unità',
        'rarity' => 'Comune',
        'cost' => 2,
        'unique_card' => false,
    ]);
}

/**
 * Creates a deck for the user with the given cards as [card => quantity] pairs
 * Crea un mazzo per l'utente con le carte indicate come coppie [carta => quantità]
 */
function makeDeck(User $user, array $cards = [], array $attributes = []): Deck
{
    $deck = Deck::create($attributes + ['user_id' => $user->id, 'name' => 'Mazzo di prova', 'format' => 'premier', 'is_public' => true, 'version' => 1]);
    foreach ($cards as [$card, $quantity]) {
        $deck->cards()->attach($card->id, ['quantity' => $quantity]);
    }

    return $deck;
}

/**
 * Records a loan: copies of an original card the user holds on loan from a lender (free-text name) for one deck (without a deck the loan covers nothing)
 * Registra un prestito: copie di una carta originale che l'utente ha in prestito da qualcuno (nome libero) per un mazzo (senza mazzo il prestito non copre nulla)
 */
function makeLoan(User $user, Card $card, string $lender = 'Luca', int $quantity = 1, ?Deck $deck = null): CardLoan
{
    return CardLoan::create(['user_id' => $user->id, 'deck_id' => $deck?->id, 'card_id' => $card->id, 'lender_name' => $lender, 'quantity' => $quantity]);
}
