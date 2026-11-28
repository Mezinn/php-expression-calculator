<?php

declare(strict_types=1);

namespace Mezinn\Number\Tests\Support;

use Mezinn\Number\Engine\BcMathCalculator;
use Mezinn\Number\Engine\Calculator;
use Mezinn\Number\Engine\GmpCalculator;
use Mezinn\Number\Engine\NativeCalculator;

/**
 * Every calculator the current PHP can run, by name, for tests that must hold for all of them.
 */
final class Calculators
{
    /**
     * @return array<string, array{Calculator}>
     */
    public static function available(): array
    {
        $calculators = ['native' => [new NativeCalculator()]];

        if (extension_loaded('gmp')) {
            $calculators['gmp'] = [new GmpCalculator()];
        }

        if (extension_loaded('bcmath')) {
            $calculators['bcmath'] = [new BcMathCalculator()];
        }

        return $calculators;
    }
}
