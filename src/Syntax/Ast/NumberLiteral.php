<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * A number written in the expression, such as 19.99.
 */
final readonly class NumberLiteral implements Node
{
    public function __construct(
        public Decimal $value,
        public Span $span,
    ) {}

    public function span(): Span
    {
        return $this->span;
    }

    public function accept(NodeVisitor $visitor): mixed
    {
        return $visitor->visitNumber($this);
    }
}
