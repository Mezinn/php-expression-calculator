<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

/**
 * How tightly operators bind, loosest first.
 */
enum Precedence: int
{
    case Conditional = 1;
    case Or = 2;
    case And = 3;

    /**
     * Looser than comparisons, so "not total > 100" is not (total > 100).
     */
    case Not = 4;
    case Equality = 5;
    case Comparison = 6;
    case Additive = 7;
    case Multiplicative = 8;

    /**
     * Unary minus and plus. Tighter than multiplication, looser than powers: -2 ^ 2 is -(2 ^ 2).
     */
    case Prefix = 9;
    case Power = 10;

    public function isLooserThan(self $other): bool
    {
        return $this->value < $other->value;
    }
}
