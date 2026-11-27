<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Functions\Builtins;
use Mezinn\ExpressionCalculator\Functions\FunctionError;
use Mezinn\ExpressionCalculator\Functions\InvalidArgument;
use Mezinn\ExpressionCalculator\Money\CurrencyMismatch;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\InvalidOperation;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;

/**
 * @param list<Decimal|Money|bool|string> $arguments strings become Decimals
 */
function builtin(string $name, array $arguments, MathContext $context = new MathContext()): string
{
    $function = Builtins::registry()->get($name) ?? throw new LogicException("No built-in {$name}()");
    $values = array_map(static fn(Decimal|Money|bool|string $value): Decimal|Money|bool => is_string($value) ? Decimal::of($value) : $value, $arguments);

    $result = $function->call($values, $context);

    return is_bool($result) ? ($result ? 'true' : 'false') : $result->toString();
}

it('has the documented functions', function (): void {
    expect(Builtins::registry()->names())->toBe(['abs', 'ceil', 'floor', 'max', 'min', 'round', 'sqrt']);
});

it('takes absolute values', function (): void {
    expect(builtin('abs', ['-2.50']))->toBe('2.50')
        ->and(builtin('abs', [Money::of('-5', 'EUR')]))->toBe('5.00 EUR');
});

it('finds the smallest and the largest value', function (string $function, array $arguments, string $expected): void {
    expect(builtin($function, $arguments))->toBe($expected);
})->with([
    ['min', ['3'], '3'],
    ['min', ['3', '-1.5', '2'], '-1.5'],
    ['max', ['3', '-1.5', '2'], '3'],
    ['max', ['1.0', '1.00'], '1.0'],
    ['min', [Money::of(5, 'EUR'), Money::of('4.99', 'EUR')], '4.99 EUR'],
]);

it('refuses to compare numbers with money or different currencies', function (): void {
    expect(fn(): string => builtin('max', ['1', Money::of(1, 'EUR')]))
        ->toThrow(FunctionError::class, 'max() cannot compare a number with money.')
        ->and(fn(): string => builtin('min', [Money::of(1, 'EUR'), Money::of(1, 'USD')]))
        ->toThrow(CurrencyMismatch::class);
});

it('rounds numbers to whole numbers or to places', function (string $function, array $arguments, string $expected): void {
    expect(builtin($function, $arguments))->toBe($expected);
})->with([
    ['round', ['2.5'], '3'],
    ['round', ['-2.5'], '-3'],
    ['round', ['2.345', '2'], '2.35'],
    ['round', ['2', '2'], '2.00'],
    ['floor', ['2.7'], '2'],
    ['floor', ['-2.1'], '-3'],
    ['floor', ['2.789', '1'], '2.7'],
    ['ceil', ['2.1'], '3'],
    ['ceil', ['-2.7'], '-2'],
    ['ceil', ['2.701', '2'], '2.71'],
]);

it('rounds money to the minor unit by default', function (string $function, string $amount, ?string $places, string $expected): void {
    $arguments = $places === null ? [Money::of($amount, 'EUR')] : [Money::of($amount, 'EUR'), $places];

    expect(builtin($function, $arguments))->toBe($expected);
})->with([
    ['round', '23.7881', null, '23.79 EUR'],
    ['round', '23.7881', '0', '24.00 EUR'],
    ['round', '23.7881', '3', '23.788 EUR'],
    ['floor', '23.7881', null, '23.78 EUR'],
    ['ceil', '23.7811', null, '23.79 EUR'],
]);

it('rounds with the mode of the context', function (): void {
    expect(builtin('round', ['2.5'], new MathContext(rounding: RoundingMode::HalfEven)))->toBe('2')
        ->and(builtin('round', [Money::of('0.125', 'EUR')], new MathContext(rounding: RoundingMode::HalfEven)))->toBe('0.12 EUR');
});

it('refuses negative or fractional places', function (): void {
    expect(fn(): string => builtin('round', ['2.5', '-1']))->toThrow(InvalidOperation::class)
        ->and(fn(): string => builtin('round', ['2.5', '1.5']))->toThrow(InvalidArgument::class, 'round() expects argument 2 to be a whole number, got number 1.5');
});

it('takes square roots to the scale of the context', function (): void {
    expect(builtin('sqrt', ['2']))->toBe('1.4142135623730950488')
        ->and(builtin('sqrt', ['2'], new MathContext(4)))->toBe('1.4142')
        ->and(builtin('sqrt', ['6.25']))->toBe('2.5')
        ->and(fn(): string => builtin('sqrt', [Money::of(4, 'EUR')]))->toThrow(InvalidArgument::class)
        ->and(fn(): string => builtin('sqrt', ['-1']))->toThrow(InvalidOperation::class);
});

it('builds the registry once', function (): void {
    expect(Builtins::registry())->toBe(Builtins::registry());
});
