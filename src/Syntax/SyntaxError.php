<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

use InvalidArgumentException;

/**
 * The expression is not well formed. The message says where and shows it:
 *
 *     Unexpected character "&" at column 7. Use "&&" or "and".
 *
 *         price & qty
 *               ^
 */
final class SyntaxError extends InvalidArgumentException implements SourceError
{
    use PointsAtSource;

    public static function unexpectedCharacter(string $expression, Span $span, string $character): self
    {
        return new self(
            sprintf('Unexpected character "%s"', addcslashes($character, "\0..\37\"\\")),
            $expression,
            $span,
            hint: match ($character) {
                '&' => 'Use "&&" or "and".',
                '|' => 'Use "||" or "or".',
                '=' => 'Use "==" to compare.',
                '.' => 'Numbers need a digit before the decimal point, such as 0.5.',
                default => null,
            },
        );
    }

    public static function missingFraction(string $expression, Span $span): self
    {
        return new self('Expected digits after the decimal point', $expression, $span);
    }
}
