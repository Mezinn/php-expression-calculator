<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * A prefix operator: -x, +x, not x.
 */
final readonly class UnaryOperation implements Node
{
    public function __construct(
        public UnaryOperator $operator,
        public Node $operand,
        public Span $span,
    ) {}

    public function span(): Span
    {
        return $this->span;
    }

    public function accept(NodeVisitor $visitor): mixed
    {
        return $visitor->visitUnary($this);
    }
}
