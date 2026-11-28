<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * condition ? then : else. Only the chosen branch is evaluated.
 */
final readonly class Conditional implements Node
{
    public function __construct(
        public Node $condition,
        public Node $then,
        public Node $else,
        public Span $span,
    ) {}

    public function span(): Span
    {
        return $this->span;
    }

    public function accept(NodeVisitor $visitor): mixed
    {
        return $visitor->visitConditional($this);
    }
}
