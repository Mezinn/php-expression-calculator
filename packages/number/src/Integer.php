<?php

declare(strict_types=1);

namespace Mezinn\Number;

use JsonSerializable;
use Mezinn\Number\Engine\Calculator;
use Mezinn\Number\Engine\Calculators;
use Stringable;

/**
 * An integer of any size. Immutable, and closed under its operations: an Integer combines only
 * with other Integers, and division says how to round. There is deliberately no way to create
 * one from a float.
 */
final readonly class Integer implements JsonSerializable, Stringable
{
    /**
     * The most digits a string may have, so that untrusted input cannot make the process work on
     * numbers with millions of digits.
     */
    public const int MAX_INPUT_DIGITS = 1000;

    /**
     * The most digits a power may have, estimated before computing as the digits of the base
     * times the exponent.
     */
    public const int MAX_POWER_DIGITS = 10_000;

    /**
     * @param numeric-string $value canonical
     */
    private function __construct(
        private string $value,
    ) {}

    /**
     * @throws InvalidNumber if the string is not a plain integer such as "42" or "-7"
     */
    public static function of(int|string $value): self
    {
        if (is_int($value)) {
            return new self((string) $value);
        }

        if (preg_match('/^([+-]?)(\d+)$/D', $value, $parts) !== 1) {
            throw InvalidNumber::fromString($value, 'an integer');
        }

        if (mb_strlen($parts[2]) > self::MAX_INPUT_DIGITS) {
            throw InvalidNumber::tooManyDigits(self::MAX_INPUT_DIGITS);
        }

        return new self(Digits::canonical($parts[1] === '-', $parts[2]));
    }

    public static function zero(): self
    {
        return new self('0');
    }

    public static function one(): self
    {
        return new self('1');
    }

    public function plus(self $that): self
    {
        return new self(self::calculator()->add($this->value, $that->value));
    }

    public function minus(self $that): self
    {
        return new self(self::calculator()->subtract($this->value, $that->value));
    }

    public function multipliedBy(self $that): self
    {
        return new self(self::calculator()->multiply($this->value, $that->value));
    }

    /**
     * @throws DivisionByZero
     * @throws RoundingNecessary if $rounding is Unnecessary and the quotient is not whole
     */
    public function dividedBy(self $divisor, RoundingMode $rounding): self
    {
        if ($divisor->isZero()) {
            throw DivisionByZero::create();
        }

        $calculator = self::calculator();
        [$quotient, $remainder] = $calculator->divide($this->value, $divisor->value);

        if ($remainder === '0') {
            return new self($quotient);
        }

        if ($rounding === RoundingMode::Unnecessary) {
            throw RoundingNecessary::notWhole();
        }

        $sign = $this->sign() === $divisor->sign() ? 1 : -1;
        $half = $calculator->compare($calculator->multiply(Digits::abs($remainder), '2'), Digits::abs($divisor->value));

        return $rounding->roundsAwayFromZero($sign, $half, Digits::isOdd($quotient))
            ? new self($calculator->add($quotient, $sign === 1 ? '1' : '-1'))
            : new self($quotient);
    }

    /**
     * The remainder of truncating division; it has the sign of the dividend: -7 % 2 = -1.
     *
     * @throws DivisionByZero
     */
    public function remainder(self $divisor): self
    {
        if ($divisor->isZero()) {
            throw DivisionByZero::create();
        }

        return new self(self::calculator()->divide($this->value, $divisor->value)[1]);
    }

    /**
     * @throws InvalidOperation if the exponent is negative or the power would be too large
     */
    public function power(int $exponent): self
    {
        if ($exponent < 0) {
            throw InvalidOperation::negativeExponent($exponent);
        }

        if ($exponent > intdiv(self::MAX_POWER_DIGITS, Digits::count($this->value))) {
            throw InvalidOperation::powerTooLarge(self::MAX_POWER_DIGITS);
        }

        return new self(self::calculator()->power($this->value, $exponent));
    }

    /**
     * The largest integer whose square does not exceed this one.
     *
     * @throws InvalidOperation for negative numbers
     */
    public function squareRoot(): self
    {
        if ($this->isNegative()) {
            throw InvalidOperation::negativeSquareRoot();
        }

        return new self(self::calculator()->squareRoot($this->value));
    }

    public function negated(): self
    {
        return new self(Digits::negate($this->value));
    }

    public function abs(): self
    {
        return new self(Digits::abs($this->value));
    }

    /**
     * @return -1|0|1
     */
    public function sign(): int
    {
        return Digits::sign($this->value);
    }

    public function isZero(): bool
    {
        return $this->value === '0';
    }

    public function isNegative(): bool
    {
        return Digits::isNegative($this->value);
    }

    public function isPositive(): bool
    {
        return $this->sign() === 1;
    }

    /**
     * @return -1|0|1
     */
    public function compareTo(self $that): int
    {
        return self::calculator()->compare($this->value, $that->value);
    }

    public function isEqualTo(self $that): bool
    {
        return $this->value === $that->value;
    }

    public function isLessThan(self $that): bool
    {
        return $this->compareTo($that) < 0;
    }

    public function isLessThanOrEqualTo(self $that): bool
    {
        return $this->compareTo($that) <= 0;
    }

    public function isGreaterThan(self $that): bool
    {
        return $this->compareTo($that) > 0;
    }

    public function isGreaterThanOrEqualTo(self $that): bool
    {
        return $this->compareTo($that) >= 0;
    }

    /**
     * @throws InvalidOperation if the integer does not fit a PHP int
     */
    public function toInt(): int
    {
        $calculator = self::calculator();

        if ($calculator->compare($this->value, (string) PHP_INT_MAX) > 0 || $calculator->compare($this->value, (string) PHP_INT_MIN) < 0) {
            throw InvalidOperation::integerOverflow($this->value);
        }

        return (int) $this->value;
    }

    public function toDecimal(): Decimal
    {
        return Decimal::of($this->value);
    }

    /**
     * @return numeric-string
     */
    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function jsonSerialize(): string
    {
        return $this->value;
    }

    private static function calculator(): Calculator
    {
        return Calculators::current();
    }
}
