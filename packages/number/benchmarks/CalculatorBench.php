<?php

declare(strict_types=1);

namespace Mezinn\Number\Benchmarks;

use Generator;
use Mezinn\Number\Engine\BcMathCalculator;
use Mezinn\Number\Engine\Calculator;
use Mezinn\Number\Engine\GmpCalculator;
use Mezinn\Number\Engine\NativeCalculator;
use PhpBench\Attributes\ParamProviders;
use PhpBench\Attributes\Subject;

/**
 * The three calculators on integers of money size, of 100 digits, and of 1,000 digits.
 */
final readonly class CalculatorBench
{
    /**
     * @param array{calculator: string, digits: int} $params
     */
    #[Subject]
    #[ParamProviders(['calculators', 'sizes'])]
    public function multiply(array $params): void
    {
        [$a, $b] = self::operands($params['digits']);

        self::calculator($params['calculator'])->multiply($a, $b);
    }

    /**
     * @param array{calculator: string, digits: int} $params
     */
    #[Subject]
    #[ParamProviders(['calculators', 'sizes'])]
    public function divide(array $params): void
    {
        [$a, $b] = self::operands($params['digits']);

        self::calculator($params['calculator'])->divide(self::calculator($params['calculator'])->multiply($a, $a), $b);
    }

    /**
     * @return Generator<string, array{calculator: string}>
     */
    public function calculators(): Generator
    {
        yield 'native' => ['calculator' => 'native'];

        if (extension_loaded('gmp')) {
            yield 'gmp' => ['calculator' => 'gmp'];
        }

        if (extension_loaded('bcmath')) {
            yield 'bcmath' => ['calculator' => 'bcmath'];
        }
    }

    /**
     * @return Generator<string, array{digits: int}>
     */
    public function sizes(): Generator
    {
        yield '10 digits' => ['digits' => 10];
        yield '100 digits' => ['digits' => 100];
        yield '1000 digits' => ['digits' => 1000];
    }

    private static function calculator(string $name): Calculator
    {
        return match ($name) {
            'gmp' => new GmpCalculator(),
            'bcmath' => new BcMathCalculator(),
            default => new NativeCalculator(),
        };
    }

    /**
     * @return array{numeric-string, numeric-string}
     */
    private static function operands(int $digits): array
    {
        $a = mb_substr(str_repeat('1234567890', intdiv($digits, 10) + 1), 0, $digits);
        $b = mb_substr(str_repeat('9876543210', intdiv($digits, 10) + 1), 0, $digits);

        return [is_numeric($a) ? $a : '1', is_numeric($b) ? $b : '1'];
    }
}
