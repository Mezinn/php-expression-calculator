<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Functions\Type;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;

it('knows the type of a value', function (Decimal|Money|bool $value, Type $type, string $description): void {
    expect(Type::of($value))->toBe($type)
        ->and(Type::describe($value))->toBe($description);
})->with([
    [Decimal::of('2.5'), Type::Number, 'number 2.5'],
    [Money::of('19.99', 'EUR'), Type::Money, 'money 19.99 EUR'],
    [true, Type::Boolean, 'boolean true'],
    [false, Type::Boolean, 'boolean false'],
]);

it('accepts whole numbers that fit an int as integers', function (string $value, bool $accepted): void {
    expect(Type::Integer->accepts(Decimal::of($value)))->toBe($accepted);
})->with([
    ['2', true],
    ['2.000', true],
    ['-7', true],
    [(string) PHP_INT_MAX, true],
    [(string) PHP_INT_MIN, true],
    ['2.5', false],
    ['9223372036854775808', false],
    ['-9223372036854775809', false],
]);

it('reads well in a sentence', function (): void {
    expect(array_map(static fn(Type $type): string => $type->phrase(), Type::cases()))
        ->toBe(['a number', 'money', 'a boolean', 'a whole number']);
});
