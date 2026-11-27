<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

/**
 * A range of characters in the source of an expression: zero-based offsets, $end exclusive.
 */
final readonly class Span
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    public static function covering(self $first, self $last): self
    {
        return new self($first->start, $last->end);
    }

    public function length(): int
    {
        return $this->end - $this->start;
    }
}
