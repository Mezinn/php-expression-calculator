<?php

declare(strict_types=1);

namespace Mezinn\Number\Engine;

/**
 * Integer arithmetic on canonical strings: an optional minus sign and decimal digits, with no
 * leading zeros, no plus sign, and no negative zero. Implementations may assume that every
 * operand is canonical and must return canonical strings.
 *
 * This is the extension point of the package: anything that can add, multiply, and divide
 * integers can back Integer and Decimal.
 */
interface Calculator
{
    /**
     * @param numeric-string $a
     * @param numeric-string $b
     *
     * @return numeric-string
     */
    public function add(string $a, string $b): string;

    /**
     * @param numeric-string $a
     * @param numeric-string $b
     *
     * @return numeric-string
     */
    public function subtract(string $a, string $b): string;

    /**
     * @param numeric-string $a
     * @param numeric-string $b
     *
     * @return numeric-string
     */
    public function multiply(string $a, string $b): string;

    /**
     * Truncating division: the quotient is rounded towards zero, and the remainder has the sign
     * of the dividend, so that $a = $quotient * $b + $remainder.
     *
     * @param numeric-string $a
     * @param numeric-string $b not zero
     *
     * @return array{numeric-string, numeric-string} the quotient and the remainder
     */
    public function divide(string $a, string $b): array;

    /**
     * @param numeric-string $base
     * @param int<0, max> $exponent
     *
     * @return numeric-string
     */
    public function power(string $base, int $exponent): string;

    /**
     * The largest integer whose square does not exceed $a.
     *
     * @param numeric-string $a not negative
     *
     * @return numeric-string
     */
    public function squareRoot(string $a): string;

    /**
     * @param numeric-string $a
     * @param numeric-string $b
     *
     * @return -1|0|1
     */
    public function compare(string $a, string $b): int;
}
