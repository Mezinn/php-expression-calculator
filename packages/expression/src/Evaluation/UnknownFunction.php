<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\PointsAtSource;
use Mezinn\ExpressionCalculator\Syntax\SourceError;
use OutOfBoundsException;

final class UnknownFunction extends OutOfBoundsException implements SourceError
{
    use PointsAtSource;

    /**
     * @param list<string> $known the functions the calculator has
     */
    public static function at(string $expression, FunctionCall $call, array $known): self
    {
        return new self(
            sprintf('Unknown function %s()', $call->name),
            $expression,
            $call->nameSpan(),
            hint: Suggestion::hint($call->name, $known),
        );
    }
}
