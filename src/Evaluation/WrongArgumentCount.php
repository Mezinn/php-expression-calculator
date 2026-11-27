<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use InvalidArgumentException;
use Mezinn\ExpressionCalculator\Functions\ExpressionFunction;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\PointsAtSource;
use Mezinn\ExpressionCalculator\Syntax\SourceError;

final class WrongArgumentCount extends InvalidArgumentException implements SourceError
{
    use PointsAtSource;

    public static function at(string $expression, FunctionCall $call, ExpressionFunction $function): self
    {
        return new self(
            sprintf('%s() takes %s, %d given', $function->name, $function->describeArity(), count($call->arguments)),
            $expression,
            $call->span,
        );
    }
}
