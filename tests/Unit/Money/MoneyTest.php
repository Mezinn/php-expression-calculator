<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Money\Currency;
use Mezinn\ExpressionCalculator\Money\CurrencyMismatch;
use Mezinn\ExpressionCalculator\Money\InvalidCurrency;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\DivisionByZero;
use Mezinn\ExpressionCalculator\Number\InvalidNumber;
use Mezinn\ExpressionCalculator\Number\InvalidOperation;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;
use Mezinn\ExpressionCalculator\Number\RoundingNecessary;

describe('creating', function (): void {
    it('widens the amount to the minor unit', function (string|int $amount, string $currency, string $expected): void {
        expect(Money::of($amount, $currency)->toString())->toBe($expected);
    })->with([
        ['19.99', 'EUR', '19.99 EUR'],
        [5, 'EUR', '5.00 EUR'],
        ['5.5', 'KWD', '5.500 KWD'],
        ['1500', 'JPY', '1500 JPY'],
        ['19.999', 'EUR', '19.999 EUR'],
    ]);

    it('accepts a Decimal and a Currency', function (): void {
        $money = Money::of(Decimal::of('1.5'), new Currency('BTC', 8));

        expect($money->toString())->toBe('1.50000000 BTC')
            ->and($money->amount()->toString())->toBe('1.50000000')
            ->and($money->currency()->code)->toBe('BTC');
    });

    it('creates from minor units', function (int $minor, string $currency, string $expected): void {
        expect(Money::ofMinor($minor, $currency)->toString())->toBe($expected);
    })->with([
        [1999, 'EUR', '19.99 EUR'],
        [-5, 'EUR', '-0.05 EUR'],
        [1500, 'JPY', '1500 JPY'],
        [1, 'KWD', '0.001 KWD'],
    ]);

    it('has a zero', function (): void {
        expect(Money::zero('USD')->toString())->toBe('0.00 USD');
    });

    it('refuses bad amounts and unknown currencies', function (): void {
        expect(fn(): Money => Money::of('19,99', 'EUR'))->toThrow(InvalidNumber::class)
            ->and(fn(): Money => Money::of('19.99', 'EURO'))->toThrow(InvalidCurrency::class);
    });
});

describe('arithmetic', function (): void {
    it('adds and subtracts in one currency', function (): void {
        $price = Money::of('19.99', 'EUR');

        expect($price->plus(Money::of('0.01', 'EUR'))->toString())->toBe('20.00 EUR')
            ->and($price->minus(Money::of('20', 'EUR'))->toString())->toBe('-0.01 EUR');
    });

    it('refuses to mix currencies', function (): void {
        expect(fn(): Money => Money::of(1, 'EUR')->plus(Money::of(1, 'USD')))
            ->toThrow(CurrencyMismatch::class, 'Cannot mix EUR and USD.')
            ->and(fn(): Money => Money::of(1, 'EUR')->minus(Money::of(1, new Currency('EUR', 4))))
            ->toThrow(CurrencyMismatch::class, 'Cannot mix EUR with 2 and with 4 fraction digits.');
    });

    it('multiplies without rounding', function (): void {
        expect(Money::of('19.99', 'EUR')->multipliedBy('1.19')->toString())->toBe('23.7881 EUR')
            ->and(Money::of('19.99', 'EUR')->multipliedBy(3)->toString())->toBe('59.97 EUR')
            ->and(Money::of('10', 'EUR')->multipliedBy('0.5')->toString())->toBe('5.000 EUR');
    });

    it('divides with the precision of a context', function (string $amount, string $divisor, string $expected): void {
        expect(Money::of($amount, 'EUR')->dividedBy($divisor, new MathContext())->toString())->toBe($expected);
    })->with([
        ['10.00', '4', '2.50 EUR'],
        ['10.00', '3', '3.33333333333333333333 EUR'],
        ['10.00', '0.5', '20.00 EUR'],
    ]);

    it('refuses to divide by zero', function (): void {
        expect(fn(): Money => Money::of(10, 'EUR')->dividedBy(0, new MathContext()))->toThrow(DivisionByZero::class);
    });

    it('negates and takes the absolute value', function (): void {
        expect(Money::of('1.50', 'EUR')->negated()->toString())->toBe('-1.50 EUR')
            ->and(Money::of('-1.50', 'EUR')->abs()->toString())->toBe('1.50 EUR');
    });
});

describe('rounding', function (): void {
    it('rounds to the minor unit', function (string $amount, RoundingMode $rounding, string $expected): void {
        expect(Money::of($amount, 'EUR')->rounded($rounding)->toString())->toBe($expected);
    })->with([
        ['23.7881', RoundingMode::HalfUp, '23.79 EUR'],
        ['23.785', RoundingMode::HalfUp, '23.79 EUR'],
        ['23.785', RoundingMode::HalfEven, '23.78 EUR'],
        ['23.7881', RoundingMode::Down, '23.78 EUR'],
        ['-23.785', RoundingMode::HalfUp, '-23.79 EUR'],
        ['23.78', RoundingMode::Unnecessary, '23.78 EUR'],
    ]);

    it('rounds to other places but keeps the minor unit', function (): void {
        $money = Money::of('23.7881', 'EUR');

        expect($money->rounded(RoundingMode::HalfUp, 0)->toString())->toBe('24.00 EUR')
            ->and($money->rounded(RoundingMode::HalfUp, 3)->toString())->toBe('23.788 EUR');
    });

    it('refuses to round when told rounding is unnecessary', function (): void {
        expect(fn(): Money => Money::of('23.7881', 'EUR')->rounded(RoundingMode::Unnecessary))
            ->toThrow(RoundingNecessary::class);
    });

    it('refuses negative places', function (): void {
        expect(fn(): Money => Money::of(1, 'EUR')->rounded(RoundingMode::HalfUp, -1))->toThrow(InvalidOperation::class);
    });

    it('knows whether it fits the minor unit', function (string $amount, bool $expected): void {
        expect(Money::of($amount, 'EUR')->isRounded())->toBe($expected);
    })->with([
        ['19.99', true],
        ['19.990', true],
        ['19.991', false],
    ]);

    it('converts to minor units', function (): void {
        expect(Money::of('19.99', 'EUR')->toMinorUnits())->toBe(1999)
            ->and(Money::of('19.990', 'EUR')->toMinorUnits())->toBe(1999)
            ->and(Money::of('1500', 'JPY')->toMinorUnits())->toBe(1500)
            ->and(fn(): int => Money::of('19.991', 'EUR')->toMinorUnits())->toThrow(RoundingNecessary::class);
    });
});

describe('comparison', function (): void {
    it('compares amounts regardless of scale', function (): void {
        $price = Money::of('19.99', 'EUR');

        expect($price->compareTo(Money::of('19.990', 'EUR')))->toBe(0)
            ->and($price->isEqualTo(Money::of('19.990', 'EUR')))->toBeTrue()
            ->and($price->isLessThan(Money::of('20', 'EUR')))->toBeTrue()
            ->and($price->isLessThanOrEqualTo(Money::of('19.99', 'EUR')))->toBeTrue()
            ->and($price->isGreaterThan(Money::of('19.98', 'EUR')))->toBeTrue()
            ->and($price->isGreaterThanOrEqualTo(Money::of('20', 'EUR')))->toBeFalse();
    });

    it('refuses to compare currencies', function (): void {
        expect(fn(): bool => Money::of(1, 'EUR')->isEqualTo(Money::of(1, 'USD')))->toThrow(CurrencyMismatch::class);
    });

    it('knows its currency and sign', function (): void {
        $refund = Money::of('-5', 'EUR');

        expect($refund->isSameCurrencyAs(Money::zero('EUR')))->toBeTrue()
            ->and($refund->isSameCurrencyAs(Money::zero('USD')))->toBeFalse()
            ->and($refund->sign())->toBe(-1)
            ->and($refund->isNegative())->toBeTrue()
            ->and($refund->isPositive())->toBeFalse()
            ->and($refund->isZero())->toBeFalse()
            ->and(Money::zero('EUR')->isZero())->toBeTrue();
    });
});

describe('output', function (): void {
    it('prints the amount and the currency', function (): void {
        $money = Money::of('19.99', 'EUR');

        expect((string) $money)->toBe('19.99 EUR')
            ->and(json_encode($money, JSON_THROW_ON_ERROR))->toBe('{"amount":"19.99","currency":"EUR"}');
    });
});
