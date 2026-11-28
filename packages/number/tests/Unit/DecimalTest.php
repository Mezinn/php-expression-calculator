<?php

declare(strict_types=1);

use Mezinn\Number\Decimal;
use Mezinn\Number\DivisionByZero;
use Mezinn\Number\Integer;
use Mezinn\Number\InvalidNumber;
use Mezinn\Number\InvalidOperation;
use Mezinn\Number\RoundingMode;
use Mezinn\Number\RoundingNecessary;

describe('creating', function (): void {
    it('keeps the scale it was written with', function (string $input, string $expected): void {
        expect(Decimal::of($input)->toString())->toBe($expected);
    })->with([
        ['19.99', '19.99'],
        ['0.10', '0.10'],
        ['-0.5', '-0.5'],
        ['+3', '3'],
        ['007', '7'],
        ['-0', '0'],
        ['123456789012345678901234567890.123456789', '123456789012345678901234567890.123456789'],
    ]);

    it('creates from integers', function (int $input): void {
        expect(Decimal::of($input)->toString())->toBe((string) $input);
    })->with([0, 42, -42, PHP_INT_MAX, PHP_INT_MIN]);

    it('rejects anything but a plain decimal', function (string $input): void {
        expect(fn(): Decimal => Decimal::of($input))->toThrow(InvalidNumber::class);
    })->with(['', ' 1', '1 ', '.5', '1.', '1e3', '1/3', '1,5', 'abc', '1_000', '0x1A', 'NAN', 'INF', '--1', '1.2.3', "1\n"]);

    it('limits the number of digits', function (): void {
        $limit = Decimal::MAX_INPUT_DIGITS;

        expect(Decimal::of(str_repeat('9', $limit))->toString())->toHaveLength($limit)
            ->and(fn(): Decimal => Decimal::of(str_repeat('9', $limit + 1)))
            ->toThrow(InvalidNumber::class, "Numbers may have at most {$limit} digits.");
    });

    it('quotes rejected input safely', function (): void {
        expect(fn(): Decimal => Decimal::of("1\n\"" . str_repeat('x', 50)))
            ->toThrow(InvalidNumber::class, '"1\n\"' . str_repeat('x', 37) . '…" is not a decimal number.');
    });

    it('has zero and one', function (): void {
        expect(Decimal::zero()->toString())->toBe('0')
            ->and(Decimal::one()->toString())->toBe('1');
    });
});

describe('exact arithmetic', function (): void {
    it('adds without binary floating point errors', function (): void {
        expect(Decimal::of('0.1')->plus(Decimal::of('0.2'))->toString())->toBe('0.3');
    });

    it('adds, subtracts and multiplies exactly', function (string $a, string $operation, string $b, string $expected): void {
        $result = match ($operation) {
            '+' => Decimal::of($a)->plus(Decimal::of($b)),
            '-' => Decimal::of($a)->minus(Decimal::of($b)),
            '*' => Decimal::of($a)->multipliedBy(Decimal::of($b)),
        };

        expect($result->toString())->toBe($expected);
    })->with([
        ['19.99', '+', '0.01', '20.00'],
        ['1.5', '+', '-2.25', '-0.75'],
        ['99999999999999999999.99', '+', '0.01', '100000000000000000000.00'],
        ['10', '-', '0.001', '9.999'],
        ['-1.10', '-', '-1.1', '0.00'],
        ['1.10', '*', '2.5', '2.750'],
        ['-0.5', '*', '0.5', '-0.25'],
        ['123456789.123456789', '*', '987654321.987654321', '121932631356500531.347203169112635269'],
    ]);

    it('combines only with decimals', function (): void {
        expect(Decimal::of('1.5')->plus(Decimal::one())->minus(Decimal::of('0.5'))->multipliedBy(Decimal::of(3))->toString())->toBe('6.0');
    });

    it('negates and takes the absolute value', function (): void {
        expect(Decimal::of('1.50')->negated()->toString())->toBe('-1.50')
            ->and(Decimal::of('-1.50')->abs()->toString())->toBe('1.50')
            ->and(Decimal::of('0')->negated()->toString())->toBe('0');
    });

    it('never changes the original', function (): void {
        $decimal = Decimal::of('1.5');

        $decimal->plus(Decimal::one());
        $decimal->negated();
        $decimal->toScale(4);

        expect($decimal->toString())->toBe('1.5');
    });
});

describe('division', function (): void {
    it('rounds the quotient to the given scale', function (string $a, string $b, int $scale, RoundingMode $rounding, string $expected): void {
        expect(Decimal::of($a)->dividedBy(Decimal::of($b), $scale, $rounding)->toString())->toBe($expected);
    })->with([
        ['1', '3', 4, RoundingMode::HalfUp, '0.3333'],
        ['2', '3', 4, RoundingMode::HalfUp, '0.6667'],
        ['-2', '3', 4, RoundingMode::Down, '-0.6666'],
        ['-2', '3', 4, RoundingMode::Floor, '-0.6667'],
        ['10', '4', 0, RoundingMode::HalfEven, '2'],
        ['1', '4', 2, RoundingMode::Unnecessary, '0.25'],
        ['19.99', '1', 4, RoundingMode::Unnecessary, '19.9900'],
    ]);

    it('refuses to divide by zero', function (string $zero): void {
        expect(fn(): Decimal => Decimal::one()->dividedBy(Decimal::of($zero), 2, RoundingMode::HalfUp))
            ->toThrow(DivisionByZero::class, 'Division by zero.');
    })->with(['0', '0.00', '-0']);

    it('refuses to round when told rounding is unnecessary', function (): void {
        expect(fn(): Decimal => Decimal::one()->dividedBy(Decimal::of('3'), 10, RoundingMode::Unnecessary))
            ->toThrow(RoundingNecessary::class);
    });

    it('refuses a negative scale', function (): void {
        expect(fn(): Decimal => Decimal::one()->dividedBy(Decimal::of('3'), -1, RoundingMode::HalfUp))
            ->toThrow(InvalidOperation::class, 'The scale must be zero or positive, -1 given.');
    });
});

describe('rounding', function (): void {
    // The classic table from java.math.RoundingMode, extended with the two half-to-infinity modes.
    $table = [
        //       Up    Down  Ceil  Floor HalfUp HalfDown HalfCeil HalfFloor HalfEven
        '5.5' => ['6', '5', '6', '5', '6', '5', '6', '5', '6'],
        '2.5' => ['3', '2', '3', '2', '3', '2', '3', '2', '2'],
        '1.6' => ['2', '1', '2', '1', '2', '2', '2', '2', '2'],
        '1.1' => ['2', '1', '2', '1', '1', '1', '1', '1', '1'],
        '1.0' => ['1', '1', '1', '1', '1', '1', '1', '1', '1'],
        '-1.0' => ['-1', '-1', '-1', '-1', '-1', '-1', '-1', '-1', '-1'],
        '-1.1' => ['-2', '-1', '-1', '-2', '-1', '-1', '-1', '-1', '-1'],
        '-1.6' => ['-2', '-1', '-1', '-2', '-2', '-2', '-2', '-2', '-2'],
        '-2.5' => ['-3', '-2', '-2', '-3', '-3', '-2', '-2', '-3', '-2'],
        '-5.5' => ['-6', '-5', '-5', '-6', '-6', '-5', '-5', '-6', '-6'],
    ];
    $modes = [
        RoundingMode::Up,
        RoundingMode::Down,
        RoundingMode::Ceiling,
        RoundingMode::Floor,
        RoundingMode::HalfUp,
        RoundingMode::HalfDown,
        RoundingMode::HalfCeiling,
        RoundingMode::HalfFloor,
        RoundingMode::HalfEven,
    ];

    $cases = [];
    foreach ($table as $input => $expectations) {
        foreach ($modes as $index => $mode) {
            $cases["{$input} {$mode->name}"] = [(string) $input, $mode, $expectations[$index]];
        }
    }

    it('rounds like every other decimal library', function (string $input, RoundingMode $mode, string $expected): void {
        expect(Decimal::of($input)->toScale(0, $mode)->toString())->toBe($expected);
    })->with($cases);

    it('widens the scale without rounding', function (): void {
        expect(Decimal::of('1.5')->toScale(4)->toString())->toBe('1.5000');
    });

    it('drops trailing zeros without being told to round', function (): void {
        expect(Decimal::of('1.500')->toScale(1)->toString())->toBe('1.5');
    });

    it('refuses to drop digits by default', function (): void {
        expect(fn(): Decimal => Decimal::of('1.55')->toScale(1))
            ->toThrow(RoundingNecessary::class, 'The result needs more than 1 decimal place; pass a rounding mode other than Unnecessary.');
    });

    it('refuses a negative scale', function (): void {
        expect(fn(): Decimal => Decimal::of('1')->toScale(-2))->toThrow(InvalidOperation::class);
    });

    it('strips trailing zeros', function (string $input, string $expected): void {
        expect(Decimal::of($input)->withoutTrailingZeros()->toString())->toBe($expected);
    })->with([
        ['1.2500', '1.25'],
        ['3.00', '3'],
        ['100', '100'],
        ['0.000', '0'],
    ]);
});

describe('comparison', function (): void {
    it('compares values regardless of scale', function (string $a, string $b, int $expected): void {
        expect(Decimal::of($a)->compareTo(Decimal::of($b)))->toBe($expected);
    })->with([
        ['1.0', '1.00', 0],
        ['-0', '0', 0],
        ['0.1', '0.09', 1],
        ['-0.1', '-0.09', -1],
        ['99999999999999999999', '99999999999999999998.9999', 1],
    ]);

    it('answers comparison questions', function (): void {
        $one = Decimal::of('1.0');

        expect($one->isEqualTo(Decimal::one()))->toBeTrue()
            ->and($one->isLessThan(Decimal::of('1.01')))->toBeTrue()
            ->and($one->isLessThanOrEqualTo(Decimal::of('1')))->toBeTrue()
            ->and($one->isGreaterThan(Decimal::of('0.99')))->toBeTrue()
            ->and($one->isGreaterThanOrEqualTo(Decimal::of('1.00')))->toBeTrue()
            ->and($one->isGreaterThan(Decimal::of('1')))->toBeFalse();
    });

    it('knows its sign', function (string $input, int $sign): void {
        $decimal = Decimal::of($input);

        expect($decimal->sign())->toBe($sign)
            ->and($decimal->isZero())->toBe($sign === 0)
            ->and($decimal->isNegative())->toBe($sign < 0)
            ->and($decimal->isPositive())->toBe($sign > 0);
    })->with([
        ['0.00', 0],
        ['0.01', 1],
        ['-0.01', -1],
    ]);

    it('knows its scale', function (): void {
        expect(Decimal::of('1.250')->scale())->toBe(3)
            ->and(Decimal::of('7')->scale())->toBe(0);
    });
});

describe('output', function (): void {
    it('prints plain notation', function (): void {
        $decimal = Decimal::of('1250.00');

        expect((string) $decimal)->toBe('1250.00')
            ->and(json_encode(['total' => $decimal], JSON_THROW_ON_ERROR))->toBe('{"total":"1250.00"}');
    });
});

describe('powers, roots and remainders', function (): void {
    it('raises to whole powers exactly', function (string $base, int $exponent, string $expected): void {
        expect(Decimal::of($base)->power($exponent)->toString())->toBe($expected);
    })->with([
        ['1.5', 2, '2.25'],
        ['-2', 3, '-8'],
        ['10', 0, '1'],
        ['0', 0, '1'],
        ['1.1', 10, '2.5937424601'],
        ['2', 64, '18446744073709551616'],
    ]);

    it('refuses negative exponents, which need a precision', function (): void {
        expect(fn(): Decimal => Decimal::of('2')->power(-1))
            ->toThrow(InvalidOperation::class, 'The exponent must be zero or positive, -1 given.');
    });

    it('refuses powers that would grow past the digit limit', function (): void {
        $limit = Decimal::MAX_POWER_DIGITS;

        expect(Decimal::of('9')->power($limit)->toString())->toHaveLength(9543)
            ->and(fn(): Decimal => Decimal::of('9')->power($limit + 1))
            ->toThrow(InvalidOperation::class, "The power would have more than {$limit} digits.")
            ->and(fn(): Decimal => Decimal::of('99')->power(intdiv($limit, 2) + 1))
            ->toThrow(InvalidOperation::class)
            ->and(fn(): Decimal => Decimal::of('2')->power(PHP_INT_MAX))
            ->toThrow(InvalidOperation::class);
    });

    it('takes square roots to the given scale', function (string $input, int $scale, RoundingMode $rounding, string $expected): void {
        expect(Decimal::of($input)->squareRoot($scale, $rounding)->toString())->toBe($expected);
    })->with([
        ['2', 10, RoundingMode::HalfUp, '1.4142135624'],
        ['2', 10, RoundingMode::Down, '1.4142135623'],
        ['2', 0, RoundingMode::Up, '2'],
        ['16', 2, RoundingMode::Unnecessary, '4.00'],
        ['0.25', 1, RoundingMode::Unnecessary, '0.5'],
        ['0', 3, RoundingMode::HalfUp, '0.000'],
    ]);

    it('refuses square roots of negative numbers', function (): void {
        expect(fn(): Decimal => Decimal::of('-4')->squareRoot(2, RoundingMode::HalfUp))
            ->toThrow(InvalidOperation::class, 'Negative numbers have no real square root.');
    });

    it('refuses to round an irrational root when told rounding is unnecessary', function (): void {
        expect(fn(): Decimal => Decimal::of('2')->squareRoot(50, RoundingMode::Unnecessary))
            ->toThrow(RoundingNecessary::class);
    });

    it('keeps the sign of the dividend in remainders', function (string $a, string $b, string $expected): void {
        expect(Decimal::of($a)->remainder(Decimal::of($b))->toString())->toBe($expected);
    })->with([
        ['7', '2', '1'],
        ['-7', '2', '-1'],
        ['7', '-2', '1'],
        ['7.5', '2', '1.5'],
        ['10.25', '0.1', '0.05'],
    ]);

    it('refuses a zero divisor in remainders', function (): void {
        expect(fn(): Decimal => Decimal::of('7')->remainder(Decimal::zero()))->toThrow(DivisionByZero::class);
    });
});

describe('integers', function (): void {
    it('knows whether it is a whole number', function (string $input, bool $expected): void {
        expect(Decimal::of($input)->isInteger())->toBe($expected);
    })->with([
        ['3', true],
        ['3.00', true],
        ['-0', true],
        ['3.01', false],
        ['-0.5', false],
    ]);

    it('converts whole numbers to int', function (): void {
        expect(Decimal::of('42.000')->toInt())->toBe(42)
            ->and(Decimal::of((string) PHP_INT_MIN)->toInt())->toBe(PHP_INT_MIN);
    });

    it('refuses to convert fractions or huge numbers to int', function (string $input, string $message): void {
        expect(fn(): int => Decimal::of($input)->toInt())->toThrow(InvalidOperation::class, $message);
    })->with([
        ['1.5', '1.5 is not a whole number.'],
        ['9223372036854775808', '9223372036854775808 does not fit a PHP integer.'],
    ]);
});

describe('conversions', function (): void {
    it('converts to an Integer only as it is told to round', function (): void {
        expect(Decimal::of('42.00')->toInteger()->toString())->toBe('42')
            ->and(Decimal::of('-2.5')->toInteger(RoundingMode::HalfEven)->toString())->toBe('-2')
            ->and(Decimal::of('2.7')->toInteger(RoundingMode::Down)->toString())->toBe('2')
            ->and(fn(): Integer => Decimal::of('2.5')->toInteger())
            ->toThrow(RoundingNecessary::class, '2.5 has a fractional part; pass a rounding mode other than Unnecessary.');
    });

    it('comes from an Integer with no decimal places', function (): void {
        $decimal = Integer::of('-120')->toDecimal();

        expect($decimal->toString())->toBe('-120')
            ->and($decimal->scale())->toBe(0);
    });

    it('prints small and negative numbers with a leading zero', function (string $input): void {
        expect(Decimal::of($input)->toString())->toBe($input);
    })->with(['-0.05', '0.001', '-12.50', '0.0']);
});
