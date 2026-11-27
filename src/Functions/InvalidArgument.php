<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

use InvalidArgumentException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

/**
 * A function was called with an argument of the wrong type. Knows which argument, so the
 * evaluator can point at it.
 */
final class InvalidArgument extends InvalidArgumentException implements CalculatorException
{
    /**
     * @param int $argument zero-based position of the argument
     */
    private function __construct(
        string $message,
        public readonly int $argument,
    ) {
        parent::__construct($message);
    }

    public static function forParameter(string $function, int $argument, Parameter $parameter, string $given): self
    {
        return new self(
            sprintf('%s() expects argument %d to be %s, got %s', $function, $argument + 1, $parameter->describeTypes(), $given),
            $argument,
        );
    }
}
