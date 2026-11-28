<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * An infix operator: a + b, a < b, a and b.
 */
final readonly class BinaryOperation implements Node
{
    public function __construct(
        public BinaryOperator $operator,
        public Node $left,
        public Node $right,
        public Span $span,
    ) {}

    public function span(): Span
    {
        return $this->span;
    }

    public function accept(NodeVisitor $visitor): mixed
    {
        return $visitor->visitBinary($this);
    }
}
