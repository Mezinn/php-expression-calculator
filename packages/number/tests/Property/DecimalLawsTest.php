<?php

declare(strict_types=1);

use Mezinn\Number\Decimal;
use Mezinn\Number\RoundingMode;
use Mezinn\Number\Tests\Support\RandomDecimals;

// Each test draws its numbers from its own seed, so a failure names the seed that reproduces it.
$seeds = range(1, 300);

it('adds and multiplies commutatively and associatively', function (int $seed): void {
    $random = new RandomDecimals($seed);
    [$a, $b, $c] = [$random->decimal(), $random->decimal(), $random->decimal()];

    expect($a->plus($b)->isEqualTo($b->plus($a)))->toBeTrue()
        ->and($a->plus($b)->plus($c)->isEqualTo($a->plus($b->plus($c))))->toBeTrue()
        ->and($a->multipliedBy($b)->isEqualTo($b->multipliedBy($a)))->toBeTrue()
        ->and($a->multipliedBy($b)->multipliedBy($c)->isEqualTo($a->multipliedBy($b->multipliedBy($c))))->toBeTrue();
})->with($seeds);

it('distributes multiplication over addition', function (int $seed): void {
    $random = new RandomDecimals($seed);
    [$a, $b, $c] = [$random->decimal(), $random->decimal(), $random->decimal()];

    expect($a->multipliedBy($b->plus($c))->isEqualTo($a->multipliedBy($b)->plus($a->multipliedBy($c))))->toBeTrue();
})->with($seeds);

it('undoes addition with subtraction and multiplication with exact division', function (int $seed): void {
    $random = new RandomDecimals($seed);
    [$a, $b] = [$random->decimal(), $random->nonZero()];

    expect($a->plus($b)->minus($b)->isEqualTo($a))->toBeTrue()
        ->and($a->minus($a)->isZero())->toBeTrue()
        ->and($a->multipliedBy($b)->dividedBy($b, $a->scale(), RoundingMode::Unnecessary)->isEqualTo($a))->toBeTrue();
})->with($seeds);

it('splits a number into a truncated quotient and a remainder', function (int $seed): void {
    $random = new RandomDecimals($seed);
    [$a, $b] = [$random->decimal(), $random->nonZero()];

    $quotient = $a->dividedBy($b, 0, RoundingMode::Down);
    $remainder = $a->remainder($b);

    expect($b->multipliedBy($quotient)->plus($remainder)->isEqualTo($a))->toBeTrue()
        ->and($remainder->abs()->isLessThan($b->abs()))->toBeTrue()
        ->and($remainder->isZero() || $remainder->sign() === $a->sign())->toBeTrue();
})->with($seeds);

it('rounds to the nearest neighbour and between floor and ceiling', function (int $seed): void {
    $random = new RandomDecimals($seed);
    $x = $random->decimal();
    $places = $random->int(0, 4);
    $half = Decimal::of('0.5')->multipliedBy(Decimal::one()->dividedBy(Decimal::of(10)->power($places), $places, RoundingMode::Unnecessary));

    $floor = $x->toScale($places, RoundingMode::Floor);
    $ceiling = $x->toScale($places, RoundingMode::Ceiling);

    foreach ([RoundingMode::HalfUp, RoundingMode::HalfDown, RoundingMode::HalfEven, RoundingMode::HalfCeiling, RoundingMode::HalfFloor] as $mode) {
        expect($x->toScale($places, $mode)->minus($x)->abs()->isLessThanOrEqualTo($half))->toBeTrue();
    }

    expect($floor->isLessThanOrEqualTo($x))->toBeTrue()
        ->and($ceiling->isGreaterThanOrEqualTo($x))->toBeTrue()
        ->and($ceiling->minus($floor)->multipliedBy(Decimal::of(10)->power($places))->isLessThanOrEqualTo(Decimal::one()))->toBeTrue();
})->with($seeds);

it('takes square roots that bracket the number', function (int $seed): void {
    $random = new RandomDecimals($seed);
    $x = $random->decimal()->abs();
    $scale = $random->int(0, 12);
    $unit = Decimal::one()->dividedBy(Decimal::of(10)->power($scale), $scale, RoundingMode::Unnecessary);

    $root = $x->squareRoot($scale, RoundingMode::Down);

    expect($root->power(2)->isLessThanOrEqualTo($x))->toBeTrue()
        ->and($root->plus($unit)->power(2)->isGreaterThan($x))->toBeTrue();
})->with($seeds);

it('divides like BCMath, which shares no code with the native engine', function (int $seed): void {
    $random = new RandomDecimals($seed);
    [$a, $b] = [$random->string(), $random->nonZero()->toString()];

    $quotient = Decimal::of($a)->dividedBy(Decimal::of($b), 20, RoundingMode::Down);

    expect($quotient->isEqualTo(Decimal::of(bcdiv($a, $b, 20))))->toBeTrue("{$a} / {$b} = {$quotient}");
})
    ->with($seeds)
    ->skip(! extension_loaded('bcmath'), 'needs BCMath as the oracle');
