<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use Mezinn\ExpressionCalculator\Exception\CalculatorException;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\PointsAtSource;
use Mezinn\ExpressionCalculator\Syntax\SourceError;
use Mezinn\Money\MoneyException;
use Mezinn\Number\NumberException;
use RuntimeException;

/**
 * A calculation failed: division by zero, mixed currencies, a function that rejected its input.
 * The original exception is the previous one, so callers can still tell them apart.
 */
final class CalculationError extends RuntimeException implements SourceError
{
    use PointsAtSource;

    public static function at(string $expression, Node $node, CalculatorException|MoneyException|NumberException $cause): self
    {
        return new self($cause->getMessage(), $expression, $node->span(), previous: $cause);
    }

    public static function fractionalExponent(string $expression, Node $exponent, string $value): self
    {
        return new self(sprintf('The exponent must be a whole number, got %s', $value), $expression, $exponent->span());
    }
}
