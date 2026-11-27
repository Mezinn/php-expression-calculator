<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Benchmarks;

use Mezinn\ExpressionCalculator\Cache\InMemoryCache;
use Mezinn\ExpressionCalculator\Cache\Psr16Cache;
use Mezinn\ExpressionCalculator\Calculator;
use Mezinn\ExpressionCalculator\Expression;
use Mezinn\ExpressionCalculator\Tests\Support\ArrayCache;
use PhpBench\Attributes\Subject;

/**
 * Compiling and evaluating from a string in one go, with every kind of cache.
 */
final readonly class CompileBench
{
    private Calculator $warm;

    private Calculator $psr16;

    public function __construct()
    {
        $this->warm = new Calculator();
        $this->warm->compile(Expressions::INVOICE);

        $this->psr16 = new Calculator(cache: new Psr16Cache(new ArrayCache()));
        $this->psr16->compile(Expressions::INVOICE);
    }

    /**
     * What a request pays without a shared cache: a new calculator, a parse and an evaluation.
     */
    #[Subject]
    public function newCalculator(): void
    {
        (new Calculator(cache: new InMemoryCache(1)))->evaluate(Expressions::INVOICE, Expressions::numbers());
    }

    #[Subject]
    public function shortcut(): void
    {
        Expression::evaluate(Expressions::INVOICE, Expressions::numbers());
    }

    #[Subject]
    public function inMemoryCache(): void
    {
        $this->warm->evaluate(Expressions::INVOICE, Expressions::numbers());
    }

    #[Subject]
    public function psr16Cache(): void
    {
        $this->psr16->evaluate(Expressions::INVOICE, Expressions::numbers());
    }
}
