<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;

/**
 * A parameter of an expression function, read from the closure's signature.
 */
final readonly class Parameter
{
    /**
     * @param non-empty-list<Type> $types
     */
    public function __construct(
        public string $name,
        public array $types,
        public bool $optional,
        public bool $variadic,
    ) {}

    public function accepts(Decimal|Money|bool $value): bool
    {
        foreach ($this->types as $type) {
            if ($type->accepts($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * "a number", "a number or money", "a number, money or a boolean".
     */
    public function describeTypes(): string
    {
        $labels = array_map(static fn(Type $type): string => $type->phrase(), $this->types);
        $last = array_pop($labels);

        return $labels === [] ? $last : implode(', ', $labels) . ' or ' . $last;
    }
}
