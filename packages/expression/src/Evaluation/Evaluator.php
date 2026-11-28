<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use Mezinn\ExpressionCalculator\Exception\CalculatorException;
use Mezinn\ExpressionCalculator\Functions\FunctionRegistry;
use Mezinn\ExpressionCalculator\Functions\InvalidArgument;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\BooleanLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Conditional;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Ast\NodeVisitor;
use Mezinn\ExpressionCalculator\Syntax\Ast\NumberLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;
use Mezinn\ExpressionCalculator\Syntax\SourceError;
use Mezinn\Money\CurrencyMismatch;
use Mezinn\Money\Money;
use Mezinn\Money\MoneyException;
use Mezinn\Number\Decimal;
use Mezinn\Number\InvalidOperation;
use Mezinn\Number\MathContext;
use Mezinn\Number\NumberException;

/**
 * Evaluates a tree for one set of variables.
 *
 * Values are numbers, money and booleans, and nothing converts between them implicitly: "and"
 * wants booleans, "+" wants two numbers or two amounts in one currency, and the condition of
 * "?:" must be a boolean. "and", "or" and "?:" evaluate only what they need, so the branch not
 * taken may divide by zero or use a variable that was not passed.
 *
 * Every error is a SourceError that points at the part of the expression that failed.
 *
 * @implements NodeVisitor<Decimal|Money|bool>
 */
final readonly class Evaluator implements NodeVisitor
{
    public function __construct(
        private string $expression,
        private FunctionRegistry $functions,
        private MathContext $context,
        private Variables $variables,
    ) {}

    /**
     * @throws SourceError
     */
    public function evaluate(Node $node): Decimal|Money|bool
    {
        return $node->accept($this);
    }

    public function visitNumber(NumberLiteral $node): Decimal
    {
        return $node->value;
    }

    public function visitBoolean(BooleanLiteral $node): bool
    {
        return $node->value;
    }

    public function visitVariable(Variable $node): Decimal|Money|bool
    {
        return $this->variables->get($node->name)
            ?? throw UnknownVariable::at($this->expression, $node, $this->variables->names());
    }

    public function visitUnary(UnaryOperation $node): Decimal|Money|bool
    {
        $operand = $node->operand->accept($this);

        return match (true) {
            $node->operator === UnaryOperator::Not && is_bool($operand) => ! $operand,
            $node->operator === UnaryOperator::Negate && ! is_bool($operand) => $operand->negated(),
            $node->operator === UnaryOperator::Identity && ! is_bool($operand) => $operand,
            default => throw TypeMismatch::unary($this->expression, $node, $node->operator, $operand),
        };
    }

    public function visitBinary(BinaryOperation $node): Decimal|Money|bool
    {
        if ($node->operator === BinaryOperator::And || $node->operator === BinaryOperator::Or) {
            return $this->logical($node);
        }

        $left = $node->left->accept($this);
        $right = $node->right->accept($this);

        try {
            return $this->apply($node, $left, $right);
        } catch (SourceError $error) {
            throw $error;
        } catch (CalculatorException|MoneyException|NumberException $error) {
            throw CalculationError::at($this->expression, $node, $error);
        }
    }

    public function visitConditional(Conditional $node): Decimal|Money|bool
    {
        $condition = $node->condition->accept($this);

        if (! is_bool($condition)) {
            throw TypeMismatch::notBoolean($this->expression, $node->condition, 'The condition', $condition);
        }

        return $condition ? $node->then->accept($this) : $node->else->accept($this);
    }

    public function visitCall(FunctionCall $node): Decimal|Money|bool
    {
        $function = $this->functions->get($node->name)
            ?? throw UnknownFunction::at($this->expression, $node, $this->functions->names());

        if (! $function->acceptsArgumentCount(count($node->arguments))) {
            throw WrongArgumentCount::at($this->expression, $node, $function);
        }

        $arguments = array_map(fn(Node $argument): Decimal|Money|bool => $argument->accept($this), $node->arguments);

        try {
            return $function->call($arguments, $this->context);
        } catch (InvalidArgument $error) {
            throw TypeMismatch::argument($this->expression, $node->arguments[$error->argument] ?? $node, $error);
        } catch (CalculatorException|MoneyException|NumberException $error) {
            throw CalculationError::at($this->expression, $node, $error);
        }
    }

    /**
     * "and" and "or" evaluate the right operand only when the left one does not decide.
     */
    private function logical(BinaryOperation $node): bool
    {
        $role = sprintf('Each side of "%s"', $node->operator->symbol());
        $left = $node->left->accept($this);

        if (! is_bool($left)) {
            throw TypeMismatch::notBoolean($this->expression, $node->left, $role, $left);
        }

        if ($left === ($node->operator === BinaryOperator::Or)) {
            return $left;
        }

        $right = $node->right->accept($this);

        if (! is_bool($right)) {
            throw TypeMismatch::notBoolean($this->expression, $node->right, $role, $right);
        }

        return $right;
    }

    private function apply(BinaryOperation $node, Decimal|Money|bool $left, Decimal|Money|bool $right): Decimal|Money|bool
    {
        $operator = $node->operator;

        if ($operator === BinaryOperator::Equal || $operator === BinaryOperator::NotEqual) {
            return $this->equals($node, $left, $right) === ($operator === BinaryOperator::Equal);
        }

        if ($left instanceof Decimal && $right instanceof Decimal) {
            return $this->numbers($node, $left, $right);
        }

        if ($left instanceof Money || $right instanceof Money) {
            return $this->money($node, $left, $right);
        }

        throw TypeMismatch::binary($this->expression, $node, $operator, $left, $right);
    }

    private function numbers(BinaryOperation $node, Decimal $left, Decimal $right): Decimal|bool
    {
        return match ($node->operator) {
            BinaryOperator::Add => $left->plus($right),
            BinaryOperator::Subtract => $left->minus($right),
            BinaryOperator::Multiply => $left->multipliedBy($right),
            BinaryOperator::Divide => $this->context->divide($left, $right),
            BinaryOperator::Remainder => $left->remainder($right),
            BinaryOperator::Power => $this->context->power($left, $this->exponent($node, $right)),
            BinaryOperator::Less => $left->isLessThan($right),
            BinaryOperator::LessOrEqual => $left->isLessThanOrEqualTo($right),
            BinaryOperator::Greater => $left->isGreaterThan($right),
            BinaryOperator::GreaterOrEqual => $left->isGreaterThanOrEqualTo($right),
            BinaryOperator::Equal, BinaryOperator::NotEqual, BinaryOperator::And, BinaryOperator::Or => throw TypeMismatch::binary($this->expression, $node, $node->operator, $left, $right),
        };
    }

    /**
     * Money adds to, subtracts from and compares with money in the same currency, and multiplies
     * and divides by numbers. Money divided by money is the ratio of the amounts, a number.
     *
     * @throws CurrencyMismatch
     */
    private function money(BinaryOperation $node, Decimal|Money|bool $left, Decimal|Money|bool $right): Decimal|Money|bool
    {
        $operator = $node->operator;

        if ($left instanceof Money && $right instanceof Money) {
            return match ($operator) {
                BinaryOperator::Add => $left->plus($right),
                BinaryOperator::Subtract => $left->minus($right),
                BinaryOperator::Divide => $this->context->divide($left->amount(), $this->sameCurrency($left, $right)->amount()),
                BinaryOperator::Less => $left->isLessThan($right),
                BinaryOperator::LessOrEqual => $left->isLessThanOrEqualTo($right),
                BinaryOperator::Greater => $left->isGreaterThan($right),
                BinaryOperator::GreaterOrEqual => $left->isGreaterThanOrEqualTo($right),
                default => throw TypeMismatch::binary($this->expression, $node, $operator, $left, $right),
            };
        }

        return match (true) {
            $operator === BinaryOperator::Multiply && $left instanceof Money && $right instanceof Decimal => $left->multipliedBy($right),
            $operator === BinaryOperator::Multiply && $left instanceof Decimal && $right instanceof Money => $right->multipliedBy($left),
            $operator === BinaryOperator::Divide && $left instanceof Money && $right instanceof Decimal => $left->dividedBy($right, $this->context),
            default => throw TypeMismatch::binary($this->expression, $node, $operator, $left, $right),
        };
    }

    /**
     * @throws CurrencyMismatch
     */
    private function sameCurrency(Money $left, Money $right): Money
    {
        return $left->isSameCurrencyAs($right) ? $right : throw CurrencyMismatch::between($left->currency(), $right->currency());
    }

    /**
     * Values of the same type compare by value: 1.0 equals 1, 19.990 EUR equals 19.99 EUR. Comparing
     * values of different types is an error rather than false, because it is always a mistake.
     */
    private function equals(BinaryOperation $node, Decimal|Money|bool $left, Decimal|Money|bool $right): bool
    {
        return match (true) {
            $left instanceof Decimal && $right instanceof Decimal => $left->isEqualTo($right),
            $left instanceof Money && $right instanceof Money => $left->isEqualTo($right),
            is_bool($left) && is_bool($right) => $left === $right,
            default => throw TypeMismatch::binary($this->expression, $node, $node->operator, $left, $right),
        };
    }

    /**
     * @throws InvalidOperation if the exponent does not fit an int
     */
    private function exponent(BinaryOperation $node, Decimal $exponent): int
    {
        if (! $exponent->isInteger()) {
            throw CalculationError::fractionalExponent($this->expression, $node->right, $exponent->toString());
        }

        return $exponent->toInt();
    }
}
