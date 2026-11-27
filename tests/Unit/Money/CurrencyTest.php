<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Money\Currency;
use Mezinn\ExpressionCalculator\Money\InvalidCurrency;

it('knows the minor units of ISO 4217 currencies', function (string $code, int $digits): void {
    $currency = Currency::of($code);

    expect($currency->code)->toBe($code)
        ->and($currency->fractionDigits)->toBe($digits);
})->with([
    ['EUR', 2],
    ['USD', 2],
    ['UAH', 2],
    ['PLN', 2],
    ['JPY', 0],
    ['KRW', 0],
    ['KWD', 3],
    ['TND', 3],
    ['CLF', 4],
]);

it('refuses codes that are not active ISO 4217 currencies', function (string $code): void {
    expect(fn(): Currency => Currency::of($code))->toThrow(InvalidCurrency::class, 'is not an ISO 4217 currency');
})->with(['eur', 'XAU', 'DEM', 'BTC', '']);

it('creates currencies outside ISO 4217', function (): void {
    $bitcoin = new Currency('BTC', 8);

    expect($bitcoin->code)->toBe('BTC')
        ->and($bitcoin->fractionDigits)->toBe(8);
});

it('refuses malformed codes', function (string $code): void {
    expect(fn(): Currency => new Currency($code, 2))->toThrow(InvalidCurrency::class, 'is not a currency code');
})->with(['EU', 'eur', '1EU', 'EURO-1', 'ABCDEFGHIJK', "EUR\n"]);

it('refuses impossible fraction digits', function (int $digits): void {
    expect(fn(): Currency => new Currency('XTS', $digits))
        ->toThrow(InvalidCurrency::class, "A currency may have 0 to 18 fraction digits, {$digits} given.");
})->with([-1, 19]);

it('compares by code and fraction digits', function (): void {
    expect(Currency::of('EUR')->equals(Currency::of('EUR')))->toBeTrue()
        ->and(Currency::of('EUR')->equals(Currency::of('USD')))->toBeFalse()
        ->and(Currency::of('EUR')->equals(new Currency('EUR', 4)))->toBeFalse();
});

it('prints as its code', function (): void {
    expect((string) Currency::of('EUR'))->toBe('EUR')
        ->and(json_encode(Currency::of('EUR'), JSON_THROW_ON_ERROR))->toBe('"EUR"');
});
