<?php

declare(strict_types=1);

use Mezinn\Number\DivisionByZero;
use Mezinn\Number\Integer;
use Mezinn\Number\InvalidNumber;
use Mezinn\Number\InvalidOperation;
use Mezinn\Number\RoundingMode;
use Mezinn\Number\RoundingNecessary;

describe('creating', function (): void {
    it('reads plain integers', function (string $input, string $expected): void {
        expect(Integer::of($input)->toString())->toBe($expected);
    })->with([
        ['42', '42'],
        ['-42', '-42'],
        ['+42', '42'],
        ['007', '7'],
        ['-0', '0'],
        ['000', '0'],
        ['123456789012345678901234567890', '123456789012345678901234567890'],
    ]);

    it('takes ints', function (int $input): void {
        expect(Integer::of($input)->toString())->toBe((string) $input);
    })->with([0, 1, -1, PHP_INT_MAX, PHP_INT_MIN]);

    it('refuses anything but a plain integer', function (string $input): void {
        expect(fn(): Integer => Integer::of($input))->toThrow(InvalidNumber::class, 'is not an integer.');
    })->with(['', ' 1', '1 ', '1.0', '1e3', '0x1A', '1_000', '--1', '+-1', "1\n"]);

    it('limits the number of digits', function (): void {
        expect(Integer::of(str_repeat('9', Integer::MAX_INPUT_DIGITS))->toString())->toHaveLength(Integer::MAX_INPUT_DIGITS)
            ->and(fn(): Integer => Integer::of(str_repeat('9', Integer::MAX_INPUT_DIGITS + 1)))
            ->toThrow(InvalidNumber::class, 'Numbers may have at most 1000 digits.');
    });

    it('has zero and one', function (): void {
        expect(Integer::zero()->toString())->toBe('0')
            ->and(Integer::one()->toString())->toBe('1');
    });
});

describe('arithmetic', function (): void {
    it('adds, subtracts and multiplies', function (): void {
        $a = Integer::of('99999999999999999999');
        $b = Integer::of('-1');

        expect($a->plus(Integer::one())->toString())->toBe('100000000000000000000')
            ->and($a->minus($b)->toString())->toBe('100000000000000000000')
            ->and($a->multipliedBy($b)->toString())->toBe('-99999999999999999999')
            ->and($a->multipliedBy(Integer::zero())->toString())->toBe('0');
    });

    it('divides with every rounding mode', function (string $a, string $b, RoundingMode $mode, string $expected): void {
        expect(Integer::of($a)->dividedBy(Integer::of($b), $mode)->toString())->toBe($expected);
    })->with([
        ['7', '2', RoundingMode::Down, '3'],
        ['7', '2', RoundingMode::Up, '4'],
        ['-7', '2', RoundingMode::Down, '-3'],
        ['-7', '2', RoundingMode::Floor, '-4'],
        ['-7', '2', RoundingMode::Ceiling, '-3'],
        ['7', '-2', RoundingMode::HalfUp, '-4'],
        ['7', '2', RoundingMode::HalfDown, '3'],
        ['5', '2', RoundingMode::HalfEven, '2'],
        ['7', '2', RoundingMode::HalfEven, '4'],
        ['-5', '2', RoundingMode::HalfCeiling, '-2'],
        ['-5', '2', RoundingMode::HalfFloor, '-3'],
        ['2', '3', RoundingMode::HalfUp, '1'],
        ['1', '3', RoundingMode::HalfUp, '0'],
        ['-1', '3', RoundingMode::Floor, '-1'],
        ['6', '3', RoundingMode::Unnecessary, '2'],
    ]);

    it('refuses to round a quotient when told rounding is unnecessary', function (): void {
        expect(fn(): Integer => Integer::of('7')->dividedBy(Integer::of('2'), RoundingMode::Unnecessary))
            ->toThrow(RoundingNecessary::class, 'The quotient is not a whole number; pass a rounding mode other than Unnecessary.');
    });

    it('refuses to divide by zero', function (): void {
        expect(fn(): Integer => Integer::one()->dividedBy(Integer::zero(), RoundingMode::Down))->toThrow(DivisionByZero::class, 'Division by zero.')
            ->and(fn(): Integer => Integer::one()->remainder(Integer::zero()))->toThrow(DivisionByZero::class);
    });

    it('keeps the sign of the dividend in remainders', function (string $a, string $b, string $expected): void {
        expect(Integer::of($a)->remainder(Integer::of($b))->toString())->toBe($expected);
    })->with([
        ['7', '2', '1'],
        ['-7', '2', '-1'],
        ['7', '-2', '1'],
        ['-6', '3', '0'],
    ]);

    it('raises to powers within the digit limit', function (): void {
        expect(Integer::of('2')->power(100)->toString())->toBe('1267650600228229401496703205376')
            ->and(Integer::of('-3')->power(3)->toString())->toBe('-27')
            ->and(Integer::zero()->power(0)->toString())->toBe('1')
            ->and(fn(): Integer => Integer::of('2')->power(-1))->toThrow(InvalidOperation::class, 'The exponent must be zero or positive, -1 given.')
            ->and(fn(): Integer => Integer::of('99')->power(5001))->toThrow(InvalidOperation::class, 'The power would have more than 10000 digits.');
    });

    it('takes the integer part of square roots', function (): void {
        expect(Integer::of('99')->squareRoot()->toString())->toBe('9')
            ->and(Integer::of('100')->squareRoot()->toString())->toBe('10')
            ->and(fn(): Integer => Integer::of('-1')->squareRoot())->toThrow(InvalidOperation::class, 'Negative numbers have no real square root.');
    });

    it('negates and takes absolute values', function (): void {
        expect(Integer::of('5')->negated()->toString())->toBe('-5')
            ->and(Integer::of('-5')->abs()->toString())->toBe('5')
            ->and(Integer::zero()->negated()->toString())->toBe('0');
    });
});

describe('comparison', function (): void {
    it('compares', function (string $a, string $b, int $expected): void {
        $left = Integer::of($a);
        $right = Integer::of($b);

        expect($left->compareTo($right))->toBe($expected)
            ->and($left->isEqualTo($right))->toBe($expected === 0)
            ->and($left->isLessThan($right))->toBe($expected < 0)
            ->and($left->isLessThanOrEqualTo($right))->toBe($expected <= 0)
            ->and($left->isGreaterThan($right))->toBe($expected > 0)
            ->and($left->isGreaterThanOrEqualTo($right))->toBe($expected >= 0);
    })->with([
        ['1', '2', -1],
        ['-1', '-2', 1],
        ['10', '9', 1],
        ['-0', '0', 0],
        ['123456789012345678901', '123456789012345678902', -1],
    ]);

    it('knows its sign', function (string $input, int $sign): void {
        $integer = Integer::of($input);

        expect($integer->sign())->toBe($sign)
            ->and($integer->isZero())->toBe($sign === 0)
            ->and($integer->isNegative())->toBe($sign < 0)
            ->and($integer->isPositive())->toBe($sign > 0);
    })->with([['0', 0], ['3', 1], ['-3', -1]]);
});

describe('output', function (): void {
    it('converts to int when it fits', function (): void {
        expect(Integer::of((string) PHP_INT_MAX)->toInt())->toBe(PHP_INT_MAX)
            ->and(Integer::of((string) PHP_INT_MIN)->toInt())->toBe(PHP_INT_MIN)
            ->and(fn(): int => Integer::of('9223372036854775808')->toInt())->toThrow(InvalidOperation::class, '9223372036854775808 does not fit a PHP integer.')
            ->and(fn(): int => Integer::of('-9223372036854775809')->toInt())->toThrow(InvalidOperation::class);
    });

    it('prints its digits', function (): void {
        $integer = Integer::of('-120');

        expect((string) $integer)->toBe('-120')
            ->and(json_encode(['n' => $integer], JSON_THROW_ON_ERROR))->toBe('{"n":"-120"}');
    });
});
