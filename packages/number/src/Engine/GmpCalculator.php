<?php

declare(strict_types=1);

namespace Mezinn\Number\Engine;

use GMP;

/**
 * Integer arithmetic with the GMP extension, the fastest of the calculators.
 */
final readonly class GmpCalculator implements Calculator
{
    /**
     * @throws UnsupportedPlatform without the gmp extension
     */
    public function __construct()
    {
        if (! extension_loaded('gmp')) {
            throw UnsupportedPlatform::missingExtension('gmp');
        }
    }

    public function add(string $a, string $b): string
    {
        return NumericString::of(gmp_strval(gmp_add($a, $b)));
    }

    public function subtract(string $a, string $b): string
    {
        return NumericString::of(gmp_strval(gmp_sub($a, $b)));
    }

    public function multiply(string $a, string $b): string
    {
        return NumericString::of(gmp_strval(gmp_mul($a, $b)));
    }

    public function divide(string $a, string $b): array
    {
        /** @var array{GMP, GMP} $result */
        $result = gmp_div_qr($a, $b, GMP_ROUND_ZERO);

        return [NumericString::of(gmp_strval($result[0])), NumericString::of(gmp_strval($result[1]))];
    }

    public function power(string $base, int $exponent): string
    {
        return NumericString::of(gmp_strval(gmp_pow($base, $exponent)));
    }

    public function squareRoot(string $a): string
    {
        return NumericString::of(gmp_strval(gmp_sqrt($a)));
    }

    public function compare(string $a, string $b): int
    {
        return gmp_cmp($a, $b) <=> 0;
    }
}
