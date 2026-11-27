<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Exception;

use Throwable;

/**
 * Implemented by every exception the package throws on purpose: catch it to handle them all.
 */
interface CalculatorException extends Throwable {}
