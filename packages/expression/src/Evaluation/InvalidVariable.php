<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use InvalidArgumentException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;
use Mezinn\ExpressionCalculator\Number\InvalidNumber;

/**
 * A value passed for a variable cannot be used in expressions.
 */
final class InvalidVariable extends InvalidArgumentException implements CalculatorException
{
    public static function invalidName(int|string $name): self
    {
        return new self(sprintf(
            'Variable name "%s" cannot appear in an expression; use a letter or "_" followed by letters, digits or "_", and no keyword.',
            addcslashes(mb_substr((string) $name, 0, 40), "\0..\37\"\\"),
        ));
    }

    public static function float(string $name): self
    {
        return new self(sprintf(
            'Variable "%s" is a float, which cannot hold most decimal fractions exactly. Pass it as a string, an int or a Decimal.',
            $name,
        ));
    }

    public static function notANumber(string $name, InvalidNumber $error): self
    {
        return new self(sprintf('Variable "%s" is not a number: %s', $name, $error->getMessage()), previous: $error);
    }

    public static function unsupportedType(string $name, string $type): self
    {
        return new self(sprintf('Variable "%s" is %s; pass a number as a string, int or Decimal, or a Money or bool.', $name, $type));
    }
}
