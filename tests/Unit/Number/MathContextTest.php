<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\DivisionByZero;
use Mezinn\ExpressionCalculator\Number\InvalidOperation;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;
use Mezinn\ExpressionCalculator\Number\RoundingNecessary;

it('defaults to 20 decimal places, rounding half up', function (): void {
    $context = new MathContext();

    expect($context->scale)->toBe(20)
        ->and($context->rounding)->toBe(RoundingMode::HalfUp);
});

it('refuses a negative scale', function (): void {
    expect(fn(): MathContext => new MathContext(-1))->toThrow(InvalidOperation::class);
});

it('divides to its scale and drops trailing zeros', function (string $a, string $b, string $expected): void {
    expect((new MathContext())->divide(Decimal::of($a), Decimal::of($b))->toString())->toBe($expected);
})->with([
    ['1', '4', '0.25'],
    ['1', '3', '0.33333333333333333333'],
    ['2', '3', '0.66666666666666666667'],
    ['10.00', '2', '5'],
    ['-1', '8', '-0.125'],
]);

it('rounds with its own mode', function (): void {
    $context = new MathContext(2, RoundingMode::Down);

    expect($context->divide(Decimal::of('2'), Decimal::of('3'))->toString())->toBe('0.66')
        ->and($context->round(Decimal::of('1.999'), 1)->toString())->toBe('1.9');
});

it('allows only exact results when rounding is unnecessary', function (): void {
    $context = new MathContext(rounding: RoundingMode::Unnecessary);

    expect($context->divide(Decimal::of('1'), Decimal::of('8'))->toString())->toBe('0.125')
        ->and(fn(): Decimal => $context->divide(Decimal::of('1'), Decimal::of('3')))
        ->toThrow(RoundingNecessary::class);
});

it('raises to negative powers by dividing', function (string $base, int $exponent, string $expected): void {
    expect((new MathContext())->power(Decimal::of($base), $exponent)->toString())->toBe($expected);
})->with([
    ['2', 10, '1024'],
    ['2', -1, '0.5'],
    ['2', -3, '0.125'],
    ['3', -1, '0.33333333333333333333'],
    ['1.5', 0, '1'],
]);

it('refuses zero to a negative power', function (): void {
    expect(fn(): Decimal => (new MathContext())->power(Decimal::zero(), -1))->toThrow(DivisionByZero::class);
});

it('refuses the most negative exponent without overflowing', function (): void {
    expect(fn(): Decimal => (new MathContext())->power(Decimal::of('2'), PHP_INT_MIN))->toThrow(InvalidOperation::class);
});

it('takes square roots to its scale', function (string $input, string $expected): void {
    expect((new MathContext())->sqrt(Decimal::of($input))->toString())->toBe($expected);
})->with([
    ['2', '1.4142135623730950488'],
    ['16', '4'],
    ['0.0625', '0.25'],
]);
