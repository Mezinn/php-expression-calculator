<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

use Mezinn\ExpressionCalculator\Exception\CalculatorException;

/**
 * An error at a known place in an expression. The message names the line and column and shows
 * the expression with a caret under the offending part; reason() is the message without them.
 */
interface SourceError extends CalculatorException
{
    public function reason(): string;

    public function expression(): string;

    public function span(): Span;

    /**
     * One-based line of the start of the span.
     */
    public function line(): int;

    /**
     * One-based column of the start of the span, in characters.
     */
    public function column(): int;
}
