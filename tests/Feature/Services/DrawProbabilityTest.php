<?php

use App\Services\DrawProbability;

beforeEach(function () {
    $this->probability = new DrawProbability();
});

test('one copy in a deck of 50 with 6 cards seen is 12%', function () {
    expect($this->probability->atLeast(50, 1, 6))->toEqualWithDelta(0.12, 1e-9);
});

test('three copies with 6 cards seen match the hand-made hypergeometric value', function () {
    // 1 − (44·43·42) / (50·49·48)
    expect($this->probability->atLeast(50, 3, 6))->toEqualWithDelta(1 - (44 * 43 * 42) / (50 * 49 * 48), 1e-9);
});

test('at least two of two copies is 6·5 / (50·49)', function () {
    expect($this->probability->atLeast(50, 2, 6, 2))->toEqualWithDelta((6 * 5) / (50 * 49), 1e-9);
});

test('no copies never show up and a deck made only of that card always does', function () {
    expect($this->probability->atLeast(50, 0, 6))->toBe(0.0)
        ->and($this->probability->atLeast(50, 50, 6))->toBe(1.0);
});

test('seeing more cards than the deck has means seeing every card', function () {
    expect($this->probability->atLeast(10, 2, 20))->toBe(1.0)
        ->and($this->probability->atLeast(10, 0, 20))->toBe(0.0)
        ->and($this->probability->atLeast(10, 1, 20, 2))->toBe(0.0);
});

test('asking for fewer than one copy is always certain, and more copies than owned is impossible', function () {
    expect($this->probability->atLeast(50, 0, 6, 0))->toBe(1.0)
        ->and($this->probability->atLeast(50, 2, 6, 3))->toBe(0.0);
});

test('the probability grows with the cards seen', function () {
    $turn1 = $this->probability->atLeast(50, 2, $this->probability->cardsSeen(1, 6, 2));
    $turn4 = $this->probability->atLeast(50, 2, $this->probability->cardsSeen(4, 6, 2));

    expect($turn4)->toBeGreaterThan($turn1);
});

test('cards seen are the opening hand plus the draws of the later turns, never more than the deck', function () {
    expect($this->probability->cardsSeen(1))->toBe(6)
        ->and($this->probability->cardsSeen(2))->toBe(8)
        ->and($this->probability->cardsSeen(6))->toBe(16)
        ->and($this->probability->cardsSeen(4, 7, 1))->toBe(10)
        ->and($this->probability->cardsSeen(6, 6, 2, 12))->toBe(12);
});

test('the expected number of copies is seen × copies / deck size', function () {
    expect($this->probability->expected(50, 4, 6))->toEqualWithDelta(0.48, 1e-9)
        ->and($this->probability->expected(0, 4, 6))->toBe(0.0)
        ->and($this->probability->expected(10, 5, 20))->toEqualWithDelta(5.0, 1e-9);
});
