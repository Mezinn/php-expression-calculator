<?php

declare(strict_types=1);

namespace Mezinn\Number\Engine;

/**
 * Integer arithmetic with the BCMath extension, at scale zero.
 */
final readonly class BcMathCalculator implements Calculator
{
    /**
     * @throws UnsupportedPlatform without the bcmath extension
     */
    public function __construct()
    {
        if (! extension_loaded('bcmath')) {
            throw UnsupportedPlatform::missingExtension('bcmath');
        }
    }

    public function add(string $a, string $b): string
    {
        return bcadd($a, $b, 0);
    }

    public function subtract(string $a, string $b): string
    {
        return bcsub($a, $b, 0);
    }

    public function multiply(string $a, string $b): string
    {
        return bcmul($a, $b, 0);
    }

    public function divide(string $a, string $b): array
    {
        // At scale zero, bcdiv() truncates and bcmod() keeps the sign of the dividend.
        return [bcdiv($a, $b, 0), bcmod($a, $b, 0)];
    }

    public function power(string $base, int $exponent): string
    {
        return bcpow($base, (string) $exponent, 0);
    }

    public function squareRoot(string $a): string
    {
        return bcsqrt($a, 0);
    }

    public function compare(string $a, string $b): int
    {
        return bccomp($a, $b, 0);
    }
}
