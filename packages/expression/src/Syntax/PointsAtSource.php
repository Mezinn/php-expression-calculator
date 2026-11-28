<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

use Throwable;

/**
 * Implements SourceError for exceptions; the class using it must extend Exception.
 *
 * The reason is a short phrase such as 'Unknown variable "vat"'; the optional hint is a full
 * sentence that tells how to fix it.
 */
trait PointsAtSource
{
    private string $reason;

    private string $expression;

    private Span $span;

    private SourceLocation $location;

    public function __construct(
        string $reason,
        string $expression,
        Span $span,
        ?string $hint = null,
        ?Throwable $previous = null,
    ) {
        $this->reason = $reason;
        $this->expression = $expression;
        $this->span = $span;
        $this->location = SourceLocation::of($expression, $span);

        parent::__construct($this->location->describe($reason, $hint), 0, $previous);
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function expression(): string
    {
        return $this->expression;
    }

    public function span(): Span
    {
        return $this->span;
    }

    public function line(): int
    {
        return $this->location->line;
    }

    public function column(): int
    {
        return $this->location->column;
    }
}
