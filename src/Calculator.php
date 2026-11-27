<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator;

use Closure;
use Mezinn\ExpressionCalculator\Cache\ExpressionCache;
use Mezinn\ExpressionCalculator\Cache\InMemoryCache;
use Mezinn\ExpressionCalculator\Evaluation\CallChecker;
use Mezinn\ExpressionCalculator\Evaluation\InvalidVariable;
use Mezinn\ExpressionCalculator\Functions\Builtins;
use Mezinn\ExpressionCalculator\Functions\ExpressionFunction;
use Mezinn\ExpressionCalculator\Functions\FunctionRegistry;
use Mezinn\ExpressionCalculator\Functions\InvalidFunction;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Syntax\SourceError;

/**
 * Compiles and evaluates expressions with a set of functions and a precision. Immutable: the
 * with*() methods return a new calculator.
 *
 *     $calculator = (new Calculator())
 *         ->withFunction('vat', fn(Money $net): Money => $net->multipliedBy('1.19'));
 *
 *     $calculator->evaluate('round(vat(price) * qty)', ['price' => Money::of('19.99', 'EUR'), 'qty' => 3]);
 */
final readonly class Calculator
{
    private FunctionRegistry $functions;

    /**
     * @param FunctionRegistry|null $functions the functions expressions may call; the built-in ones by default
     * @param ExpressionCache $cache where parsed expressions are kept; shared by the calculators derived from this one
     */
    public function __construct(
        private MathContext $context = new MathContext(),
        ?FunctionRegistry $functions = null,
        private ExpressionCache $cache = new InMemoryCache(),
    ) {
        $this->functions = $functions ?? Builtins::registry();
    }

    /**
     * Adds a function, or replaces one of the same name. See ExpressionFunction for the
     * signatures it accepts.
     *
     * @throws InvalidFunction if the closure's signature is not supported
     */
    public function withFunction(string $name, Closure $implementation): self
    {
        return new self($this->context, $this->functions->with(ExpressionFunction::fromClosure($name, $implementation)), $this->cache);
    }

    public function withContext(MathContext $context): self
    {
        return new self($context, $this->functions, $this->cache);
    }

    public function withCache(ExpressionCache $cache): self
    {
        return new self($this->context, $this->functions, $cache);
    }

    public function context(): MathContext
    {
        return $this->context;
    }

    public function functions(): FunctionRegistry
    {
        return $this->functions;
    }

    /**
     * Parses the expression, or takes the tree from the cache, and checks every function call in
     * it against this calculator's functions.
     *
     * @throws SourceError for syntax errors, unknown functions and wrong numbers of arguments
     */
    public function compile(string $expression): CompiledExpression
    {
        $tree = $this->cache->get($expression);

        if ($tree === null) {
            $tree = Parser::parse($expression);
            $this->cache->set($expression, $tree);
        }

        (new CallChecker($expression, $this->functions))->check($tree);

        return new CompiledExpression($expression, $tree, $this->functions, $this->context);
    }

    /**
     * @param array<string, mixed> $variables numbers as strings, ints or Decimals; Money; bool
     *
     * @throws InvalidVariable if a variable has a value expressions cannot use, such as a float
     * @throws SourceError if the expression is invalid or its evaluation fails, pointing at where
     */
    public function evaluate(string $expression, array $variables = []): Decimal|Money|bool
    {
        return $this->compile($expression)->evaluate($variables);
    }
}
