<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Number;

/**
 * The precision of operations that cannot always be exact: division, negative powers and square
 * roots.
 *
 * Results are computed to $scale decimal places with $rounding, then trailing zeros are dropped,
 * so 1 / 4 is 0.25 and not 0.25000000000000000000. Rounding mode Unnecessary turns any inexact
 * result into an error instead.
 */
final readonly class MathContext
{
    public const int DEFAULT_SCALE = 20;

    public function __construct(
        public int $scale = self::DEFAULT_SCALE,
        public RoundingMode $rounding = RoundingMode::HalfUp,
    ) {
        if ($scale < 0) {
            throw InvalidOperation::negativeScale($scale);
        }
    }

    /**
     * @throws DivisionByZero
     * @throws RoundingNecessary if rounding is Unnecessary and the quotient is inexact
     */
    public function divide(Decimal $dividend, Decimal $divisor): Decimal
    {
        return $dividend->dividedBy($divisor, $this->scale, $this->rounding)->withoutTrailingZeros();
    }

    /**
     * Whole powers. Negative exponents divide one by the positive power, so they round like
     * division does.
     *
     * @throws DivisionByZero for zero raised to a negative power
     * @throws InvalidOperation if the result would be too large
     * @throws RoundingNecessary if rounding is Unnecessary and the result is inexact
     */
    public function power(Decimal $base, int $exponent): Decimal
    {
        if ($exponent >= 0) {
            return $base->power($exponent);
        }

        // -PHP_INT_MIN does not fit an int; PHP_INT_MAX is refused by the digit limit just the same.
        $positive = $exponent === PHP_INT_MIN ? PHP_INT_MAX : -$exponent;

        return $this->divide(Decimal::one(), $base->power($positive));
    }

    /**
     * @throws InvalidOperation for negative numbers
     * @throws RoundingNecessary if rounding is Unnecessary and the root is irrational
     */
    public function sqrt(Decimal $value): Decimal
    {
        return $value->sqrt($this->scale, $this->rounding)->withoutTrailingZeros();
    }

    /**
     * Rounds to $places decimal places with this context's rounding mode.
     *
     * @throws InvalidOperation for a negative number of places
     * @throws RoundingNecessary if rounding is Unnecessary and digits would be lost
     */
    public function round(Decimal $value, int $places): Decimal
    {
        return $value->toScale($places, $this->rounding);
    }
}
