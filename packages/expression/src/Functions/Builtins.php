<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

use Closure;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Number\RoundingMode;

/**
 * The functions every calculator starts with.
 *
 *     abs(x)                 absolute value of a number or money
 *     min(x, ...), max(x, ...)  smallest and largest of numbers, or of money in one currency
 *     round(x, places?)      to the calculator's rounding mode
 *     floor(x, places?)      towards negative infinity
 *     ceil(x, places?)       towards positive infinity
 *     sqrt(x)                to the calculator's scale
 *
 * round, floor and ceil keep no decimal places for numbers by default, and the currency's minor
 * unit for money: round(23.7881 EUR) is 23.79 EUR.
 */
final class Builtins
{
    /**
     * Reading the signatures takes reflection, so it happens once per process; the registry is
     * immutable and safe to share.
     */
    private static ?FunctionRegistry $registry = null;

    public static function registry(): FunctionRegistry
    {
        return self::$registry ??= self::build();
    }

    private static function build(): FunctionRegistry
    {
        $registry = FunctionRegistry::empty();

        foreach (self::implementations() as $name => $implementation) {
            $registry = $registry->with(ExpressionFunction::fromClosure($name, $implementation));
        }

        return $registry;
    }

    /**
     * @return array<string, Closure>
     */
    private static function implementations(): array
    {
        return [
            'abs' => static fn(Decimal|Money $value): Decimal|Money => $value->abs(),
            'min' => static fn(Decimal|Money $first, Decimal|Money ...$rest): Decimal|Money => self::extreme('min', -1, $first, $rest),
            'max' => static fn(Decimal|Money $first, Decimal|Money ...$rest): Decimal|Money => self::extreme('max', 1, $first, $rest),
            'round' => static fn(MathContext $context, Decimal|Money $value, ?int $places = null): Decimal|Money => self::round($value, $places, $context->rounding),
            'floor' => static fn(Decimal|Money $value, ?int $places = null): Decimal|Money => self::round($value, $places, RoundingMode::Floor),
            'ceil' => static fn(Decimal|Money $value, ?int $places = null): Decimal|Money => self::round($value, $places, RoundingMode::Ceiling),
            'sqrt' => static fn(MathContext $context, Decimal $value): Decimal => $context->sqrt($value),
        ];
    }

    private static function round(Decimal|Money $value, ?int $places, RoundingMode $rounding): Decimal|Money
    {
        return $value instanceof Money
            ? $value->rounded($rounding, $places)
            : $value->toScale($places ?? 0, $rounding);
    }

    /**
     * @param -1|1 $direction -1 for the smallest value, 1 for the largest
     * @param array<Decimal|Money> $rest
     */
    private static function extreme(string $function, int $direction, Decimal|Money $first, array $rest): Decimal|Money
    {
        $extreme = $first;

        foreach ($rest as $value) {
            $comparison = match (true) {
                $value instanceof Decimal && $extreme instanceof Decimal => $value->compareTo($extreme),
                $value instanceof Money && $extreme instanceof Money => $value->compareTo($extreme),
                default => throw new FunctionError(sprintf(
                    '%s() cannot compare %s with %s.',
                    $function,
                    Type::of($extreme)->phrase(),
                    Type::of($value)->phrase(),
                )),
            };

            if ($comparison === $direction) {
                $extreme = $value;
            }
        }

        return $extreme;
    }
}
