<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Cache;

use Mezinn\ExpressionCalculator\Syntax\Ast\Node;

/**
 * Keeps parsed trees by expression, so that compiling the same expression again skips the
 * parser. Trees do not depend on functions or precision, so one cache can serve any calculator.
 */
interface ExpressionCache
{
    public function get(string $expression): ?Node;

    public function set(string $expression, Node $tree): void;
}
