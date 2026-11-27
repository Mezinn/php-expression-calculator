<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Number;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\IntegerOverflowException;
use Brick\Math\Exception\NumberFormatException;
use Brick\Math\Exception\RoundingNecessaryException;
use Brick\Math\NumberSyntax;
use Brick\Math\RoundingMode as BrickRoundingMode;
use JsonSerializable;
use Stringable;

/**
 * An exact decimal number: an arbitrary-precision integer and a scale, the number of digits after
 * the decimal point.
 *
 * Immutable. Addition, subtraction and multiplication are always exact. Anything that may need
 * infinitely many digits takes an explicit scale and rounding mode, so digits are never lost
 * without the caller asking for it. There is deliberately no way to create one from a float.
 *
 * Backed by brick/math, which uses GMP or BCMath when either is loaded. Brick types never leave
 * this class.
 */
final readonly class Decimal implements JsonSerializable, Stringable
{
    /**
     * The most digits a string may have. Keeps untrusted input from making the calculator crunch
     * numbers with millions of digits.
     */
    public const int MAX_INPUT_DIGITS = 1000;

    /**
     * The most digits a power may produce, estimated up front as the digits of the base times the
     * exponent. Without it, 9 ^ 9 ^ 9 would quietly run for hours.
     */
    public const int MAX_POWER_DIGITS = 10_000;

    private function __construct(
        private BigDecimal $value,
    ) {}

    /**
     * @throws InvalidNumber if the string is not a plain decimal number such as "19.99", "-0.5" or "3"
     */
    public static function of(self|int|string $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_int($value)) {
            return new self(BigDecimal::of($value));
        }

        try {
            return new self(BigDecimal::parse($value, NumberSyntax::DECIMAL, self::MAX_INPUT_DIGITS));
        } catch (NumberFormatException) {
            throw self::digitCount($value) > self::MAX_INPUT_DIGITS
                ? InvalidNumber::tooManyDigits(self::MAX_INPUT_DIGITS)
                : InvalidNumber::fromString($value);
        }
    }

    public static function zero(): self
    {
        return new self(BigDecimal::zero());
    }

    public static function one(): self
    {
        return new self(BigDecimal::one());
    }

    public function plus(self|int|string $that): self
    {
        return new self($this->value->plus(self::of($that)->value));
    }

    public function minus(self|int|string $that): self
    {
        return new self($this->value->minus(self::of($that)->value));
    }

    public function multipliedBy(self|int|string $that): self
    {
        return new self($this->value->multipliedBy(self::of($that)->value));
    }

    /**
     * Divides by $divisor and rounds the quotient to $scale decimal places.
     *
     * @throws DivisionByZero
     * @throws InvalidOperation for a negative scale
     * @throws RoundingNecessary if $rounding is Unnecessary and the quotient does not fit $scale
     */
    public function dividedBy(self|int|string $divisor, int $scale, RoundingMode $rounding): self
    {
        self::assertScale($scale);
        $divisor = self::of($divisor);

        if ($divisor->isZero()) {
            throw DivisionByZero::create();
        }

        try {
            return new self($this->value->dividedBy($divisor->value, $scale, self::toBrick($rounding)));
        } catch (RoundingNecessaryException) {
            throw RoundingNecessary::forScale($scale);
        }
    }

    /**
     * The remainder of truncating division; it takes the sign of the dividend: -7 % 2 = -1.
     *
     * @throws DivisionByZero
     */
    public function remainder(self|int|string $divisor): self
    {
        $divisor = self::of($divisor);

        if ($divisor->isZero()) {
            throw DivisionByZero::create();
        }

        return new self($this->value->remainder($divisor->value));
    }

    /**
     * Raises to a whole, non-negative power. Exact, so the scale multiplies: 1.5 ^ 2 = 2.25.
     *
     * @throws InvalidOperation if the exponent is negative or the result would be too large
     */
    public function power(int $exponent): self
    {
        if ($exponent < 0) {
            throw InvalidOperation::negativeExponent($exponent);
        }

        if ($exponent > intdiv(self::MAX_POWER_DIGITS, $this->value->getPrecision())) {
            throw InvalidOperation::powerTooLarge(self::MAX_POWER_DIGITS);
        }

        return new self($this->value->power($exponent));
    }

    /**
     * The square root, rounded to $scale decimal places.
     *
     * @throws InvalidOperation for negative numbers or a negative scale
     * @throws RoundingNecessary if $rounding is Unnecessary and the root does not fit $scale
     */
    public function sqrt(int $scale, RoundingMode $rounding): self
    {
        self::assertScale($scale);

        if ($this->isNegative()) {
            throw InvalidOperation::negativeSquareRoot();
        }

        try {
            return new self($this->value->sqrt($scale, self::toBrick($rounding)));
        } catch (RoundingNecessaryException) {
            throw RoundingNecessary::forScale($scale);
        }
    }

    public function negated(): self
    {
        return new self($this->value->negated());
    }

    public function abs(): self
    {
        return new self($this->value->abs());
    }

    /**
     * Changes the number of decimal places. Widening is always exact; narrowing rounds, and by
     * default refuses to drop non-zero digits.
     *
     * @throws InvalidOperation for a negative scale
     * @throws RoundingNecessary if $rounding is Unnecessary and non-zero digits would be dropped
     */
    public function toScale(int $scale, RoundingMode $rounding = RoundingMode::Unnecessary): self
    {
        self::assertScale($scale);

        try {
            return new self($this->value->toScale($scale, self::toBrick($rounding)));
        } catch (RoundingNecessaryException) {
            throw RoundingNecessary::forScale($scale);
        }
    }

    /**
     * Drops zeros at the end of the fraction: 1.2500 → 1.25, 3.00 → 3.
     */
    public function withoutTrailingZeros(): self
    {
        return new self($this->value->strippedOfTrailingZeros());
    }

    /**
     * Whether the number has no fractional part, whatever its scale: true for 3 and for 3.00.
     */
    public function isInteger(): bool
    {
        return $this->value->getFractionalPart()->isZero();
    }

    /**
     * @throws InvalidOperation if the number has a fractional part or does not fit a PHP integer
     */
    public function toInt(): int
    {
        if (! $this->isInteger()) {
            throw InvalidOperation::notAnInteger($this->toString());
        }

        try {
            return $this->value->toInt();
        } catch (IntegerOverflowException) {
            throw InvalidOperation::integerOverflow($this->toString());
        }
    }

    public function scale(): int
    {
        return $this->value->getScale();
    }

    /**
     * @return -1|0|1
     */
    public function sign(): int
    {
        return $this->value->getSign();
    }

    public function isZero(): bool
    {
        return $this->value->isZero();
    }

    public function isNegative(): bool
    {
        return $this->value->isNegative();
    }

    public function isPositive(): bool
    {
        return $this->value->isPositive();
    }

    /**
     * Compares numeric values, ignoring the scale: 1.0 and 1.00 are equal.
     *
     * @return -1|0|1
     */
    public function compareTo(self|int|string $that): int
    {
        return $this->value->compareTo(self::of($that)->value);
    }

    public function isEqualTo(self|int|string $that): bool
    {
        return $this->compareTo($that) === 0;
    }

    public function isLessThan(self|int|string $that): bool
    {
        return $this->compareTo($that) < 0;
    }

    public function isLessThanOrEqualTo(self|int|string $that): bool
    {
        return $this->compareTo($that) <= 0;
    }

    public function isGreaterThan(self|int|string $that): bool
    {
        return $this->compareTo($that) > 0;
    }

    public function isGreaterThanOrEqualTo(self|int|string $that): bool
    {
        return $this->compareTo($that) >= 0;
    }

    /**
     * The number in plain notation with all of its decimal places: "1250.00", never "1.25E+3".
     */
    public function toString(): string
    {
        return $this->value->toString();
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    private static function digitCount(string $value): int
    {
        return (int) preg_match_all('/\d/', $value);
    }

    /**
     * @phpstan-assert non-negative-int $scale
     */
    private static function assertScale(int $scale): void
    {
        if ($scale < 0) {
            throw InvalidOperation::negativeScale($scale);
        }
    }

    private static function toBrick(RoundingMode $rounding): BrickRoundingMode
    {
        return match ($rounding) {
            RoundingMode::Unnecessary => BrickRoundingMode::Unnecessary,
            RoundingMode::Up => BrickRoundingMode::Up,
            RoundingMode::Down => BrickRoundingMode::Down,
            RoundingMode::Ceiling => BrickRoundingMode::Ceiling,
            RoundingMode::Floor => BrickRoundingMode::Floor,
            RoundingMode::HalfUp => BrickRoundingMode::HalfUp,
            RoundingMode::HalfDown => BrickRoundingMode::HalfDown,
            RoundingMode::HalfCeiling => BrickRoundingMode::HalfCeiling,
            RoundingMode::HalfFloor => BrickRoundingMode::HalfFloor,
            RoundingMode::HalfEven => BrickRoundingMode::HalfEven,
        };
    }
}
