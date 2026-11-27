<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Calculator;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;
use Mezinn\ExpressionCalculator\Tests\Support\RandomDecimals;

/**
 * Builds a random arithmetic expression over variables and computes its value with BCMath, an
 * implementation that shares no code with brick/math.
 *
 * @param array<string, string> $variables filled with the values of the variables used
 *
 * @return array{string, string} the expression and its value
 */
function randomArithmetic(RandomDecimals $random, int $depth, array &$variables): array
{
    if ($depth === 0 || $random->int(0, 3) === 0) {
        $value = $random->string();

        if ($random->int(0, 1) === 0) {
            return [str_starts_with($value, '-') ? "({$value})" : $value, $value];
        }

        $name = 'v' . count($variables);
        $variables[$name] = $value;

        return [$name, $value];
    }

    [$left, $leftValue] = randomArithmetic($random, $depth - 1, $variables);
    [$right, $rightValue] = randomArithmetic($random, $depth - 1, $variables);

    // Exact operations get a scale large enough to never truncate; division truncates at 20
    // places like the calculator's context below.
    [$expression, $value] = match ($random->int(0, bccomp($rightValue, '0', 1000) === 0 ? 2 : 3)) {
        0 => ["({$left} + {$right})", bcadd($leftValue, $rightValue, 1000)],
        1 => ["({$left} - {$right})", bcsub($leftValue, $rightValue, 1000)],
        2 => ["({$left} * {$right})", bcmul($leftValue, $rightValue, 1000)],
        default => ["({$left} / {$right})", bcdiv($leftValue, $rightValue, 20)],
    };

    // BCMath pads to the scale; drop the padding so the values stay short.
    return [$expression, str_contains($value, '.') ? (string) preg_replace('/\.?0+$/', '', $value) : $value];
}

it('agrees with BCMath on random arithmetic', function (int $seed): void {
    $variables = [];
    [$expression, $expected] = randomArithmetic(new RandomDecimals($seed), 4, $variables);
    $calculator = new Calculator(new MathContext(20, RoundingMode::Down));

    $result = $calculator->compile($expression)->evaluateNumber($variables);

    expect($result->isEqualTo(Decimal::of($expected)))->toBeTrue("{$expression} = {$result}, BCMath says {$expected}");
})
    ->with(range(1, 300))
    ->skip(! extension_loaded('bcmath'), 'needs BCMath as the oracle');
