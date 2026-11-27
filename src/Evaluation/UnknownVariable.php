<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;
use Mezinn\ExpressionCalculator\Syntax\PointsAtSource;
use Mezinn\ExpressionCalculator\Syntax\SourceError;
use OutOfBoundsException;

final class UnknownVariable extends OutOfBoundsException implements SourceError
{
    use PointsAtSource;

    /**
     * @param list<string> $known the variables that were passed
     */
    public static function at(string $expression, Variable $variable, array $known): self
    {
        return new self(
            sprintf('Unknown variable "%s"', $variable->name),
            $expression,
            $variable->span,
            hint: Suggestion::hint($variable->name, $known),
        );
    }
}
