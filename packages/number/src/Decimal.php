<?php

declare(strict_types=1);

namespace Mezinn\Number;

use JsonSerializable;
use Mezinn\Number\Engine\Calculator;
use Mezinn\Number\Engine\Calculators;
use Stringable;

/**
 * An exact decimal number: an integer of any size and a scale, the number of digits after the
 * decimal point.
 *
 * Immutable, and closed under its operations: a Decimal combines only with other Decimals.
 * Addition, subtraction, and multiplication are always exact. Division and square roots take a
 * scale and a rounding mode, so digits are never lost unless the caller says how. There is
 * deliberately no way to create one from a float.
 */
final readonly class Decimal implements JsonSerializable, Stringable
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
     * @param numeric-string $unscaled canonical
     * @param int<0, max> $scale
     */
    private function __construct(
        private string $unscaled,
        private int $scale,
    ) {}

    /**
     * @throws InvalidNumber if the string is not a plain decimal number such as "19.99", "-0.5" or "3"
     */
    public static function of(int|string $value): self
    {
        if (is_int($value)) {
            return new self((string) $value, 0);
        }

        if (preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/D', $value, $parts) !== 1) {
            throw InvalidNumber::fromString($value, 'a decimal number');
        }

        $fraction = $parts[3] ?? '';

        if (mb_strlen($parts[2]) + mb_strlen($fraction) > self::MAX_INPUT_DIGITS) {
            throw InvalidNumber::tooManyDigits(self::MAX_INPUT_DIGITS);
        }

        return new self(Digits::canonical($parts[1] === '-', $parts[2] . $fraction), mb_strlen($fraction));
    }

    public static function zero(): self
    {
        return new self('0', 0);
    }

    public static function one(): self
    {
        return new self('1', 0);
    }

    public function plus(self $that): self
    {
        [$a, $b, $scale] = self::align($this, $that);

        return new self(self::calculator()->add($a, $b), $scale);
    }

    public function minus(self $that): self
    {
        [$a, $b, $scale] = self::align($this, $that);

        return new self(self::calculator()->subtract($a, $b), $scale);
    }

    /**
     * Exact: the scales add up, so 1.10 × 2.5 is 2.750.
     */
    public function multipliedBy(self $that): self
    {
        return new self(self::calculator()->multiply($this->unscaled, $that->unscaled), $this->scale + $that->scale);
    }

    /**
     * Divides and rounds the quotient to $scale decimal places.
     *
     * @throws DivisionByZero
     * @throws InvalidOperation for a negative scale
     * @throws RoundingNecessary if $rounding is Unnecessary and the quotient does not fit $scale
     */
    public function dividedBy(self $divisor, int $scale, RoundingMode $rounding): self
    {
        self::assertScale($scale);

        if ($divisor->isZero()) {
            throw DivisionByZero::create();
        }

        // Scale the integers so that their quotient has exactly $scale decimal places.
        $shift = $scale + $divisor->scale - $this->scale;
        $dividend = $shift >= 0 ? Digits::shift($this->unscaled, $shift) : $this->unscaled;
        $denominator = $shift >= 0 ? $divisor->unscaled : Digits::shift($divisor->unscaled, -$shift);

        $calculator = self::calculator();
        [$quotient, $remainder] = $calculator->divide($dividend, $denominator);

        if ($remainder === '0') {
            return new self($quotient, $scale);
        }

        if ($rounding === RoundingMode::Unnecessary) {
            throw RoundingNecessary::forScale($scale);
        }

        $sign = $this->sign() === $divisor->sign() ? 1 : -1;
        $half = $calculator->compare($calculator->multiply(Digits::abs($remainder), '2'), Digits::abs($denominator));

        return new self(self::stepAwayIf($rounding->roundsAwayFromZero($sign, $half, Digits::isOdd($quotient)), $quotient, $sign), $scale);
    }

    /**
     * The remainder of truncating division; it has the sign of the dividend: -7.5 % 2 = -1.5.
     *
     * @throws DivisionByZero
     */
    public function remainder(self $divisor): self
    {
        if ($divisor->isZero()) {
            throw DivisionByZero::create();
        }

        [$a, $b, $scale] = self::align($this, $divisor);

        return new self(self::calculator()->divide($a, $b)[1], $scale);
    }

    /**
     * Raises to a whole, non-negative power. Exact, so the scale multiplies: 1.5 ^ 2 = 2.25.
     *
     * @throws InvalidOperation if the exponent is negative or the power would be too large
     */
    public function power(int $exponent): self
    {
        if ($exponent < 0) {
            throw InvalidOperation::negativeExponent($exponent);
        }

        if ($exponent > intdiv(self::MAX_POWER_DIGITS, Digits::count($this->unscaled))) {
            throw InvalidOperation::powerTooLarge(self::MAX_POWER_DIGITS);
        }

        return new self(self::calculator()->power($this->unscaled, $exponent), $this->scale * $exponent);
    }

    /**
     * The square root, rounded to $scale decimal places.
     *
     * @throws InvalidOperation for negative numbers or a negative scale
     * @throws RoundingNecessary if $rounding is Unnecessary and the root does not fit $scale
     */
    public function squareRoot(int $scale, RoundingMode $rounding): self
    {
        self::assertScale($scale);

        if ($this->isNegative()) {
            throw InvalidOperation::negativeSquareRoot();
        }

        // Take the integer root with at least one digit to spare, and an even number of decimal
        // places under the root. Whether it was exact tells a tie from a value just above it.
        $working = max($scale + 1, intdiv($this->scale + 1, 2));
        $radicand = Digits::shift($this->unscaled, 2 * $working - $this->scale);

        $calculator = self::calculator();
        $root = $calculator->squareRoot($radicand);
        $exact = $calculator->compare($calculator->multiply($root, $root), $radicand) === 0;

        return self::drop($root, $working - $scale, $scale, $rounding, ! $exact);
    }

    public function negated(): self
    {
        return new self(Digits::negate($this->unscaled), $this->scale);
    }

    public function abs(): self
    {
        return new self(Digits::abs($this->unscaled), $this->scale);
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

        if ($scale >= $this->scale) {
            return new self(Digits::shift($this->unscaled, $scale - $this->scale), $scale);
        }

        return self::drop($this->unscaled, $this->scale - $scale, $scale, $rounding, false);
    }

    /**
     * Drops zeros at the end of the fraction: 1.2500 → 1.25, 3.00 → 3.
     */
    public function withoutTrailingZeros(): self
    {
        if ($this->isZero()) {
            return self::zero();
        }

        $zeros = min(self::trailingZeros($this->unscaled), $this->scale);

        return $zeros === 0
            ? $this
            : new self(Digits::canonical($this->isNegative(), mb_substr(Digits::abs($this->unscaled), 0, -$zeros)), max(0, $this->scale - $zeros));
    }

    /**
     * @return int<0, max>
     */
    public function scale(): int
    {
        return $this->scale;
    }

    /**
     * @return -1|0|1
     */
    public function sign(): int
    {
        return Digits::sign($this->unscaled);
    }

    public function isZero(): bool
    {
        return $this->unscaled === '0';
    }

    public function isNegative(): bool
    {
        return Digits::isNegative($this->unscaled);
    }

    public function isPositive(): bool
    {
        return $this->sign() === 1;
    }

    /**
     * Whether the number has no fractional part, whatever its scale: true for 3 and for 3.00.
     */
    public function isInteger(): bool
    {
        return $this->isZero() || self::trailingZeros($this->unscaled) >= $this->scale;
    }

    /**
     * Compares values, ignoring the scale: 1.0 and 1.00 are equal.
     *
     * @return -1|0|1
     */
    public function compareTo(self $that): int
    {
        [$a, $b] = self::align($this, $that);

        return self::calculator()->compare($a, $b);
    }

    public function isEqualTo(self $that): bool
    {
        return $this->compareTo($that) === 0;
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
     * @throws RoundingNecessary if $rounding is Unnecessary and the number has a fractional part
     */
    public function toInteger(RoundingMode $rounding = RoundingMode::Unnecessary): Integer
    {
        if ($rounding === RoundingMode::Unnecessary && ! $this->isInteger()) {
            throw RoundingNecessary::fraction($this->toString());
        }

        return Integer::of($this->toScale(0, $rounding)->unscaled);
    }

    /**
     * @throws InvalidOperation if the number has a fractional part or does not fit a PHP int
     */
    public function toInt(): int
    {
        if (! $this->isInteger()) {
            throw InvalidOperation::notAnInteger($this->toString());
        }

        return $this->toInteger()->toInt();
    }

    /**
     * The number in plain notation with all of its decimal places: "1250.00", never "1.25E+3".
     */
    public function toString(): string
    {
        if ($this->scale === 0) {
            return $this->unscaled;
        }

        $digits = mb_str_pad(Digits::abs($this->unscaled), $this->scale + 1, '0', STR_PAD_LEFT);
        $point = mb_strlen($digits) - $this->scale;

        return ($this->isNegative() ? '-' : '') . mb_substr($digits, 0, $point) . '.' . mb_substr($digits, $point);
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public function jsonSerialize(): string
    {
        return $this->toString();
    }

    /**
     * Drops the last $places digits of $unscaled, rounding, to give a number with $scale places.
     * $inexactBeyond says whether something non-zero already lies past those digits, as it does
     * for an irrational square root.
     *
     * @param numeric-string $unscaled
     * @param int $places one or more
     * @param int<0, max> $scale
     *
     * @throws RoundingNecessary if $rounding is Unnecessary and the result is inexact
     */
    private static function drop(string $unscaled, int $places, int $scale, RoundingMode $rounding, bool $inexactBeyond): self
    {
        $negative = Digits::isNegative($unscaled);
        $digits = mb_str_pad(Digits::abs($unscaled), $places + 1, '0', STR_PAD_LEFT);
        $kept = Digits::canonical($negative, mb_substr($digits, 0, -$places));
        $dropped = mb_substr($digits, -$places);

        if (! $inexactBeyond && strspn($dropped, '0') === $places) {
            return new self($kept, $scale);
        }

        if ($rounding === RoundingMode::Unnecessary) {
            throw RoundingNecessary::forScale($scale);
        }

        $sign = $negative ? -1 : 1;
        $half = strcmp($dropped, '5' . str_repeat('0', $places - 1)) <=> 0;
        $half = $half === 0 && $inexactBeyond ? 1 : $half;

        return new self(self::stepAwayIf($rounding->roundsAwayFromZero($sign, $half, Digits::isOdd($kept)), $kept, $sign), $scale);
    }

    /**
     * @param numeric-string $truncated
     * @param -1|1 $sign
     *
     * @return numeric-string
     */
    private static function stepAwayIf(bool $away, string $truncated, int $sign): string
    {
        return $away ? self::calculator()->add($truncated, $sign === 1 ? '1' : '-1') : $truncated;
    }

    /**
     * @return array{numeric-string, numeric-string, int<0, max>}
     */
    private static function align(self $a, self $b): array
    {
        $scale = max($a->scale, $b->scale);

        return [Digits::shift($a->unscaled, $scale - $a->scale), Digits::shift($b->unscaled, $scale - $b->scale), $scale];
    }

    /**
     * @param numeric-string $unscaled
     */
    private static function trailingZeros(string $unscaled): int
    {
        return strspn(strrev($unscaled), '0');
    }

    /**
     * @phpstan-assert non-negative-int $scale
     *
     * @throws InvalidOperation for a negative scale
     */
    private static function assertScale(int $scale): void
    {
        if ($scale < 0) {
            throw InvalidOperation::negativeScale($scale);
        }
    }

    private static function calculator(): Calculator
    {
        return Calculators::current();
    }
}
