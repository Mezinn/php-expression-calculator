<?php

declare(strict_types=1);

namespace Mezinn\Number\Engine;

/**
 * The calculator every Integer and Decimal uses: by default the fastest one this PHP can run,
 * GMP, then BCMath, then the native one.
 *
 * Numbers are values, so they cannot carry a calculator of their own; this is the one place
 * where a different calculator can be plugged in for the whole process.
 */
final class Calculators
{
    private static ?Calculator $calculator = null;

    public static function current(): Calculator
    {
        return self::$calculator ??= self::fastest();
    }

    /**
     * Replaces the calculator for the rest of the process, or with null, goes back to the fastest.
     */
    public static function use(?Calculator $calculator): void
    {
        self::$calculator = $calculator;
    }

    public static function fastest(): Calculator
    {
        return match (true) {
            extension_loaded('gmp') => new GmpCalculator(),
            extension_loaded('bcmath') => new BcMathCalculator(),
            default => new NativeCalculator(),
        };
    }
}
