<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator;

use Mezinn\ExpressionCalculator\Evaluation\InvalidVariable;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Syntax\SourceError;

/**
 * Shortcuts for a calculator with the built-in functions and the default precision:
 *
 *     Expression::evaluate('(price * qty) * (1 + vat) - discount', [
 *         'price' => '19.99', 'qty' => 3, 'vat' => '0.19', 'discount' => '5',
 *     ]); // Decimal 66.3643
 *
 * Use a Calculator for custom functions or another precision.
 */
final class Expression
{
    private static ?Calculator $calculator = null;

    private function __construct() {}

    /**
     * @param array<string, mixed> $variables numbers as strings, ints or Decimals; Money; bool
     *
     * @throws InvalidVariable if a variable has a value expressions cannot use, such as a float
     * @throws SourceError if the expression is invalid or its evaluation fails, pointing at where
     */
    public static function evaluate(string $expression, array $variables = []): Decimal|Money|bool
    {
        return self::calculator()->evaluate($expression, $variables);
    }

    /**
     * @throws SourceError for syntax errors, unknown functions and wrong numbers of arguments
     */
    public static function compile(string $expression): CompiledExpression
    {
        return self::calculator()->compile($expression);
    }

    private static function calculator(): Calculator
    {
        return self::$calculator ??= new Calculator();
    }
}
