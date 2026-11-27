<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax\Ast;

use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * name(argument, ...).
 */
final readonly class FunctionCall implements Node
{
    /**
     * @param list<Node> $arguments
     */
    public function __construct(
        public string $name,
        public array $arguments,
        public Span $span,
    ) {}

    public function span(): Span
    {
        return $this->span;
    }

    /**
     * Where the function name is, for errors about the function rather than the call.
     */
    public function nameSpan(): Span
    {
        return new Span($this->span->start, $this->span->start + mb_strlen($this->name));
    }

    public function accept(NodeVisitor $visitor): mixed
    {
        return $visitor->visitCall($this);
    }
}
