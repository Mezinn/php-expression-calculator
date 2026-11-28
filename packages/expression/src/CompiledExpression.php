<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator;

use Mezinn\ExpressionCalculator\Evaluation\Evaluator;
use Mezinn\ExpressionCalculator\Evaluation\InvalidVariable;
use Mezinn\ExpressionCalculator\Evaluation\TypeMismatch;
use Mezinn\ExpressionCalculator\Evaluation\Variables;
use Mezinn\ExpressionCalculator\Functions\FunctionRegistry;
use Mezinn\ExpressionCalculator\Functions\Type;
use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\MathContext;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Printer;
use Mezinn\ExpressionCalculator\Syntax\SourceError;
use Mezinn\ExpressionCalculator\Syntax\VariableNames;
use Stringable;

/**
 * An expression parsed and checked once, to be evaluated any number of times.
 *
 *     $total = $calculator->compile('round(price * qty * (1 + vat))');
 *
 *     foreach ($lines as $line) {
 *         $total->evaluateMoney(['price' => $line->price, 'qty' => $line->qty, 'vat' => '0.19']);
 *     }
 */
final readonly class CompiledExpression implements Stringable
{
    /**
     * @internal use Calculator::compile()
     */
    public function __construct(
        private string $expression,
        private Node $tree,
        private FunctionRegistry $functions,
        private MathContext $context,
    ) {}

    /**
     * @param array<string, mixed> $variables numbers as strings, ints or Decimals; Money; bool
     *
     * @throws InvalidVariable if a variable has a value expressions cannot use, such as a float
     * @throws SourceError if the evaluation fails, pointing at where
     */
    public function evaluate(array $variables = []): Decimal|Money|bool
    {
        return (new Evaluator($this->expression, $this->functions, $this->context, Variables::from($variables)))
            ->evaluate($this->tree);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TypeMismatch if the expression gives something other than a number
     */
    public function evaluateNumber(array $variables = []): Decimal
    {
        $result = $this->evaluate($variables);

        return $result instanceof Decimal ? $result : throw TypeMismatch::result($this->expression, $this->tree, Type::Number, $result);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TypeMismatch if the expression gives something other than money
     */
    public function evaluateMoney(array $variables = []): Money
    {
        $result = $this->evaluate($variables);

        return $result instanceof Money ? $result : throw TypeMismatch::result($this->expression, $this->tree, Type::Money, $result);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @throws TypeMismatch if the expression gives something other than a boolean
     */
    public function evaluateBoolean(array $variables = []): bool
    {
        $result = $this->evaluate($variables);

        return is_bool($result) ? $result : throw TypeMismatch::result($this->expression, $this->tree, Type::Boolean, $result);
    }

    /**
     * The variables the expression refers to, sorted. A variable used only in a branch that is not
     * taken does not have to be passed.
     *
     * @return list<string>
     */
    public function variables(): array
    {
        return VariableNames::of($this->tree);
    }

    /**
     * The expression as it was written.
     */
    public function expression(): string
    {
        return $this->expression;
    }

    public function tree(): Node
    {
        return $this->tree;
    }

    /**
     * The expression in canonical form: "(price*qty)*(1+vat)" is "price * qty * (1 + vat)".
     */
    public function __toString(): string
    {
        return (new Printer())->print($this->tree);
    }
}
