<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Benchmarks;

use Mezinn\ExpressionCalculator\Calculator;
use Mezinn\ExpressionCalculator\CompiledExpression;
use PhpBench\Attributes\Subject;

/**
 * Evaluating expressions that were compiled once, the way a loop over order lines would.
 */
final readonly class EvaluationBench
{
    private CompiledExpression $short;

    private CompiledExpression $invoice;

    private CompiledExpression $rule;

    public function __construct()
    {
        $calculator = new Calculator();
        $this->short = $calculator->compile(Expressions::SHORT);
        $this->invoice = $calculator->compile(Expressions::INVOICE);
        $this->rule = $calculator->compile(Expressions::RULE);
    }

    #[Subject]
    public function short(): void
    {
        $this->short->evaluate(Expressions::numbers());
    }

    #[Subject]
    public function invoice(): void
    {
        $this->invoice->evaluate(Expressions::numbers());
    }

    #[Subject]
    public function invoiceWithMoney(): void
    {
        $this->invoice->evaluate(Expressions::money());
    }

    #[Subject]
    public function rule(): void
    {
        $this->rule->evaluate(Expressions::rule());
    }
}
