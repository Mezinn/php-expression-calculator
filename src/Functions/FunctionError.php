<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

use DomainException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;

/**
 * Thrown by function implementations to reject their input; the evaluator reports it at the
 * call, like any other calculation error:
 *
 *     throw new FunctionError('The VAT rate cannot be negative.');
 */
final class FunctionError extends DomainException implements CalculatorException {}
