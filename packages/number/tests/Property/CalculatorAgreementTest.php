<?php

declare(strict_types=1);

use Mezinn\Number\Engine\Calculator;
use Mezinn\Number\Engine\NativeCalculator;
use Mezinn\Number\Tests\Support\Calculators;
use Mezinn\Number\Tests\Support\RandomIntegers;

/**
 * Runs one operation on every available calculator and returns the results by name.
 *
 * @param Closure(Calculator): mixed $operation
 *
 * @return array<string, mixed>
 */
function onEveryCalculator(Closure $operation): array
{
    return array_map(static fn(array $calculator): mixed => $operation($calculator[0]), Calculators::available());
}

/**
 * @param array<string, mixed> $results
 */
function expectAgreement(array $results): void
{
    $encoded = array_map(static fn(mixed $result): string => json_encode($result, JSON_THROW_ON_ERROR), $results);

    expect(array_unique($encoded))->toHaveCount(1, implode(', ', $encoded));
}

$seeds = range(1, 300);

it('gives the same results on every calculator', function (int $seed): void {
    $random = new RandomIntegers($seed);
    [$a, $b, $divisor] = [$random->integer(), $random->integer(), $random->nonZero(60)];
    $exponent = $random->int(0, 12);
    $natural = $random->natural(200);

    expectAgreement(onEveryCalculator(static fn(Calculator $c): string => $c->add($a, $b)));
    expectAgreement(onEveryCalculator(static fn(Calculator $c): string => $c->subtract($a, $b)));
    expectAgreement(onEveryCalculator(static fn(Calculator $c): string => $c->multiply($a, $b)));
    expectAgreement(onEveryCalculator(static fn(Calculator $c): array => $c->divide($a, $divisor)));
    expectAgreement(onEveryCalculator(static fn(Calculator $c): string => $c->power($divisor, $exponent)));
    expectAgreement(onEveryCalculator(static fn(Calculator $c): string => $c->squareRoot($natural)));
    expectAgreement(onEveryCalculator(static fn(Calculator $c): int => $c->compare($a, $b)));
})->with($seeds)->skip(count(Calculators::available()) < 2, 'needs GMP or BCMath to compare with');

it('divides so that the dividend is the quotient times the divisor plus the remainder', function (int $seed): void {
    $calculator = new NativeCalculator();
    $random = new RandomIntegers($seed);
    [$a, $b] = [$random->integer(200), $random->nonZero(100)];

    [$quotient, $remainder] = $calculator->divide($a, $b);
    $absolute = static fn(string $n): string => str_starts_with($n, '-') ? mb_substr($n, 1) : $n;

    expect($calculator->add($calculator->multiply($quotient, $b), $remainder))->toBe($a)
        ->and($calculator->compare($absolute($remainder), $absolute($b)))->toBe(-1)
        ->and($remainder === '0' || str_starts_with($remainder, '-') === str_starts_with($a, '-'))->toBeTrue();
})->with($seeds);

it('takes square roots that bracket the number', function (int $seed): void {
    $calculator = new NativeCalculator();
    $n = (new RandomIntegers($seed))->natural(200);

    $root = $calculator->squareRoot($n);
    $next = $calculator->add($root, '1');

    expect($calculator->compare($calculator->multiply($root, $root), $n))->toBeLessThanOrEqual(0)
        ->and($calculator->compare($calculator->multiply($next, $next), $n))->toBe(1);
})->with($seeds);
