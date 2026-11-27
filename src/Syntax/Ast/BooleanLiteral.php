<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * true or false.
 */
final readonly class BooleanLiteral implements Node
{
    public function __construct(
        public bool $value,
        public Span $span,
    ) {}

    public function span(): Span
    {
        return $this->span;
    }

    public function accept(NodeVisitor $visitor): mixed
    {
        return $visitor->visitBoolean($this);
    }
}
