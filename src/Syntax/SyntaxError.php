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

    public static function empty(string $expression): self
    {
        return new self('The expression is empty', $expression, new Span(0, 0));
    }

    public static function invalidNumber(string $expression, Span $span, string $reason): self
    {
        return new self($reason, $expression, $span);
    }

    public static function unexpectedToken(string $expression, Token $token, string $expected): self
    {
        return new self(sprintf('Expected %s but found %s', $expected, $token->describe()), $expression, $token->span);
    }

    public static function unclosedParenthesis(string $expression, Token $opening, Token $found): self
    {
        return new self(
            sprintf(
                'Expected ")" to close the "(" at column %d but found %s',
                SourceLocation::of($expression, $opening->span)->column,
                $found->describe(),
            ),
            $expression,
            $found->span,
        );
    }

    public static function chainedComparison(string $expression, Token $operator): self
    {
        return new self(
            sprintf('Unexpected %s after a comparison', $operator->describe()),
            $expression,
            $operator->span,
            hint: 'Comparisons do not chain; join them with "and", as in a < b and b < c.',
        );
    }

    public static function missingColon(string $expression, Token $question, Token $found): self
    {
        return new self(
            sprintf(
                'Expected ":" for the "?" at column %d but found %s',
                SourceLocation::of($expression, $question->span)->column,
                $found->describe(),
            ),
            $expression,
            $found->span,
        );
    }

    public static function looseNot(string $expression, Token $not): self
    {
        return new self(
            sprintf('Unexpected %s after an operator that binds more tightly', $not->describe()),
            $expression,
            $not->span,
            hint: 'Put the negation in parentheses.',
        );
    }

    public static function tooDeep(string $expression, Token $token, int $limit): self
    {
        return new self(sprintf('The expression is nested more than %d levels deep', $limit), $expression, $token->span);
    }

    public static function missingFraction(string $expression, Span $span): self
    {
        return new self('Expected digits after the decimal point', $expression, $span);
    }
}
