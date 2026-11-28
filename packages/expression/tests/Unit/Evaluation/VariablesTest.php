<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Evaluation\InvalidVariable;
use Mezinn\ExpressionCalculator\Evaluation\Variables;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\InvalidNumber;

it('turns numeric strings and ints into decimals', function (): void {
    $variables = Variables::from(['price' => '19.99', 'qty' => 3]);

    expect((string) $variables->get('price'))->toBe('19.99')
        ->and((string) $variables->get('qty'))->toBe('3')
        ->and($variables->get('price'))->toBeInstanceOf(Decimal::class);
});

it('keeps decimals, money and booleans as they are', function (): void {
    $total = Money::of(5, 'EUR');
    $rate = Decimal::of('0.19');

    $variables = Variables::from(['total' => $total, 'rate' => $rate, 'vip' => false]);

    expect($variables->get('total'))->toBe($total)
        ->and($variables->get('rate'))->toBe($rate)
        ->and($variables->get('vip'))->toBeFalse()
        ->and($variables->get('missing'))->toBeNull()
        ->and($variables->names())->toBe(['total', 'rate', 'vip']);
});

it('refuses floats', function (): void {
    expect(fn(): Variables => Variables::from(['price' => 0.1]))
        ->toThrow(InvalidVariable::class, 'Variable "price" is a float, which cannot hold most decimal fractions exactly. Pass it as a string, an int or a Decimal.');
});

it('refuses strings that are not numbers', function (): void {
    try {
        Variables::from(['price' => '19,99']);
        $this->fail('No InvalidVariable');
    } catch (InvalidVariable $error) {
        expect($error->getMessage())->toBe('Variable "price" is not a number: "19,99" is not a decimal number.')
            ->and($error->getPrevious())->toBeInstanceOf(InvalidNumber::class);
    }
});

it('refuses other types', function (mixed $value, string $type): void {
    expect(fn(): Variables => Variables::from(['x' => $value]))
        ->toThrow(InvalidVariable::class, "Variable \"x\" is {$type};");
})->with([
    [null, 'null'],
    [[1], 'array'],
    [new stdClass(), 'stdClass'],
]);

it('refuses names an expression could not use', function (int|string $name): void {
    expect(fn(): Variables => Variables::from([$name => 1]))
        ->toThrow(InvalidVariable::class, "Variable name \"{$name}\" cannot appear in an expression");
})->with(['unit-price', '1st', '', 'true', 'and', 0]);

it('quotes rejected names safely', function (): void {
    expect(fn(): Variables => Variables::from(["a\nb" => 1]))
        ->toThrow(InvalidVariable::class, 'Variable name "a\nb" cannot appear');
});
