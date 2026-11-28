<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * A node of a parsed expression. Nodes are immutable and know where they came from in the source,
 * so evaluation errors can point at the part of the expression that failed.
 */
interface Node
{
    public function span(): Span;

    /**
     * @template T
     *
     * @param NodeVisitor<T> $visitor
     *
     * @return T
     */
    public function accept(NodeVisitor $visitor): mixed;
}
