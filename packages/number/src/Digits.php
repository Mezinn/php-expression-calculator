<?php

declare(strict_types=1);

namespace Mezinn\Number;

use Mezinn\Number\Engine\NumericString;

/**
 * Digit-level work on canonical integer strings that needs no arithmetic.
 *
 * @internal
 */
final class Digits
{
    /**
     * @param numeric-string $digits decimal digits without a sign, possibly with leading zeros
     *
     * @return numeric-string
     */
    public static function canonical(bool $negative, string $digits): string
    {
        $digits = (string) preg_replace('/^0+(?=\d)/', '', $digits);

        return NumericString::of($negative && $digits !== '0' ? '-' . $digits : $digits);
    }

    /**
     * @param numeric-string $integer
     */
    public static function isNegative(string $integer): bool
    {
        return str_starts_with($integer, '-');
    }

    /**
     * @param numeric-string $integer
     *
     * @return -1|0|1
     */
    public static function sign(string $integer): int
    {
        return match (true) {
            $integer === '0' => 0,
            self::isNegative($integer) => -1,
            default => 1,
        };
    }

    /**
     * @param numeric-string $integer
     *
     * @return numeric-string
     */
    public static function abs(string $integer): string
    {
        return self::isNegative($integer) ? NumericString::of(mb_substr($integer, 1)) : $integer;
    }

    /**
     * @param numeric-string $integer
     *
     * @return numeric-string
     */
    public static function negate(string $integer): string
    {
        return match (true) {
            $integer === '0' => '0',
            self::isNegative($integer) => self::abs($integer),
            default => NumericString::of('-' . $integer),
        };
    }

    /**
     * The number of digits, without the sign.
     *
     * @param numeric-string $integer
     */
    public static function count(string $integer): int
    {
        return mb_strlen($integer) - (self::isNegative($integer) ? 1 : 0);
    }

    /**
     * @param numeric-string $integer
     */
    public static function isOdd(string $integer): bool
    {
        return (int) mb_substr($integer, -1) % 2 === 1;
    }

    /**
     * Multiplies by a power of ten by appending zeros.
     *
     * @param numeric-string $integer
     * @param int<0, max> $places
     *
     * @return numeric-string
     */
    public static function shift(string $integer, int $places): string
    {
        return $integer === '0' || $places === 0 ? $integer : NumericString::of($integer . str_repeat('0', $places));
    }
}
