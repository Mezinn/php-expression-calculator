<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * A name that is not followed by "(": its value comes from the variables passed in.
 */
final readonly class Variable implements Node
{
    public function __construct(
        public string $name,
        public Span $span,
    ) {}

    public function span(): Span
    {
        return $this->span;
    }

    public function accept(NodeVisitor $visitor): mixed
    {
        return $visitor->visitVariable($this);
    }
}
