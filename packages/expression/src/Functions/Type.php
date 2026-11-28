<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\Number\Decimal;

/**
 * The types of values in expressions, plus whole numbers, which functions may ask for.
 */
enum Type
{
    case Number;
    case Money;
    case Boolean;

    /**
     * A number without a fractional part that fits a PHP int; passed to functions as int.
     */
    case Integer;

    public static function of(Decimal|Money|bool $value): self
    {
        return match (true) {
            $value instanceof Decimal => self::Number,
            $value instanceof Money => self::Money,
            default => self::Boolean,
        };
    }

    /**
     * The value with its type, for error messages: "number 2.5", "money 19.99 EUR", "boolean true".
     */
    public static function describe(Decimal|Money|bool $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'boolean true' : 'boolean false',
            default => self::of($value)->label() . ' ' . $value->toString(),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Number => 'number',
            self::Money => 'money',
            self::Boolean => 'boolean',
            self::Integer => 'whole number',
        };
    }

    /**
     * The label as it reads in a sentence: "a number", "money".
     */
    public function phrase(): string
    {
        return $this === self::Money ? 'money' : 'a ' . $this->label();
    }

    public function accepts(Decimal|Money|bool $value): bool
    {
        return match ($this) {
            self::Number => $value instanceof Decimal,
            self::Money => $value instanceof Money,
            self::Boolean => is_bool($value),
            self::Integer => $value instanceof Decimal
                && $value->isInteger()
                && $value->isGreaterThanOrEqualTo(Decimal::of(PHP_INT_MIN))
                && $value->isLessThanOrEqualTo(Decimal::of(PHP_INT_MAX)),
        };
    }
}
