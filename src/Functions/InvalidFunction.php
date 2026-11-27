<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

use LogicException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

/**
 * A closure cannot be used as an expression function. A mistake in the code that registers it,
 * not in an expression.
 */
final class InvalidFunction extends LogicException implements CalculatorException
{
    public static function invalidName(string $name): self
    {
        return new self(sprintf('"%s" cannot be a function name; use a letter or "_" followed by letters, digits or "_", and no keyword.', $name));
    }

    public static function unsupportedParameter(string $function, string $parameter, string $type): self
    {
        return new self(sprintf(
            'Parameter $%s of %s() is %s; use Decimal, Money, bool or int, or a union of the first three.',
            $parameter,
            $function,
            $type === '' ? 'untyped' : 'typed ' . $type,
        ));
    }

    public static function nullableParameter(string $function, string $parameter): self
    {
        return new self(sprintf('Parameter $%s of %s() may be null only as an optional parameter that defaults to null.', $parameter, $function));
    }

    public static function byReference(string $function, string $parameter): self
    {
        return new self(sprintf('Parameter $%s of %s() cannot be passed by reference.', $parameter, $function));
    }

    public static function unsupportedReturnType(string $function, string $type): self
    {
        return new self(sprintf(
            '%s() returns %s; declare Decimal, Money or bool, or a union of them.',
            $function,
            $type === '' ? 'an undeclared type' : $type,
        ));
    }
}
