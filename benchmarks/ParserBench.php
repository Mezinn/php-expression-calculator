<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Benchmarks;

use Mezinn\ExpressionCalculator\Syntax\Parser;
use PhpBench\Attributes\Subject;

/**
 * Lexing and parsing alone, without checking calls or evaluating.
 */
final class ParserBench
{
    #[Subject]
    public function short(): void
    {
        Parser::parse(Expressions::SHORT);
    }

    #[Subject]
    public function invoice(): void
    {
        Parser::parse(Expressions::INVOICE);
    }

    #[Subject]
    public function rule(): void
    {
        Parser::parse(Expressions::RULE);
    }
}
