<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Evaluation\CalculationError;
use Mezinn\ExpressionCalculator\Evaluation\TypeMismatch;
use Mezinn\ExpressionCalculator\Money\Currency;
use Mezinn\ExpressionCalculator\Money\CurrencyMismatch;
use Mezinn\ExpressionCalculator\Money\Money;

/**
 * @return array<string, Money|string>
 */
function order(): array
{
    return [
        'price' => Money::of('19.99', 'EUR'),
        'qty' => '3',
        'vat' => '0.19',
        'discount' => Money::of('5', 'EUR'),
        'shipping' => Money::of('4.90', 'EUR'),
        'dollars' => Money::of('10', 'USD'),
    ];
}

it('calculates with money exactly and rounds only when asked', function (string $expression, string $expected): void {
    expect(calculate($expression, order()))->toBe($expected);
})->with([
    ['(price * qty) * (1 + vat) - discount', '66.3643 EUR'],
    ['round((price * qty) * (1 + vat) - discount)', '66.36 EUR'],
    ['price + shipping', '24.89 EUR'],
    ['qty * price', '59.97 EUR'],
    ['price / 4', '4.9975 EUR'],
    ['discount / 2', '2.50 EUR'],
    ['shipping / price', '0.24512256128064032016'],
    ['-discount', '-5.00 EUR'],
    ['+discount', '5.00 EUR'],
    ['max(price, shipping * 5)', '24.50 EUR'],
    ['abs(discount - price)', '14.99 EUR'],
]);

it('compares money in one currency', function (string $expression, string $expected): void {
    expect(calculate($expression, order()))->toBe($expected);
})->with([
    ['price * qty > shipping * 10', 'true'],
    ['price <= price', 'true'],
    ['price < discount', 'false'],
    ['price >= shipping', 'true'],
    ['discount == shipping * 1', 'false'],
    ['price * qty - price * 2 == price', 'true'],
    ['price != discount', 'true'],
    ['price * qty > 100 * shipping / shipping * discount', 'false'],
]);

it('refuses to mix currencies and says where', function (string $expression, int $column): void {
    $error = expectEvaluationError($expression, order(), CalculationError::class, "Cannot mix EUR and USD at column {$column}.");

    expect($error->getPrevious())->toBeInstanceOf(CurrencyMismatch::class);
})->with([
    ['price + dollars', 1],
    ['1 + 2 > 0 and price < dollars', 15],
    ['price == dollars', 1],
    ['price / dollars', 1],
]);

it('refuses to mix money with numbers where that has no meaning', function (string $expression, string $message): void {
    expectEvaluationError($expression, order(), TypeMismatch::class, $message);
})->with([
    ['price + 1', 'Cannot use "+" with money and a number at column 1. Money adds to and compares with money only; numbers can multiply or divide it.'],
    ['price > 10', 'Cannot use ">" with money and a number at column 1. Money adds to'],
    ['price == 19.99', 'Cannot use "==" with money and a number at column 1.'],
    ['2 / price', 'Cannot use "/" with a number and money at column 1.'],
    ['price * price', 'Cannot use "*" with money and money at column 1.'],
    ['price % 2', 'Cannot use "%" with money and a number at column 1.'],
    ['price ^ 2', 'Cannot use "^" with money and a number at column 1.'],
    ['price and true', 'Each side of "and" must be a boolean, got money 19.99 EUR at column 1.'],
    ['not price', 'Cannot use "not" with money at column 1.'],
]);

it('tells apart the same code with different minor units', function (): void {
    $variables = ['a' => Money::of(1, 'EUR'), 'b' => Money::of(1, new Currency('EUR', 4))];

    expectEvaluationError('a + b', $variables, CalculationError::class, 'Cannot mix EUR with 2 and with 4 fraction digits at column 1.');
});
