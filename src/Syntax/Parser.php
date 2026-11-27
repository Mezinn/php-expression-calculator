<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Syntax;

use LogicException;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\InvalidNumber;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\BooleanLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Conditional;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Ast\NumberLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Precedence;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;

/**
 * Turns an expression into a tree with a Pratt parser.
 *
 * Instead of one method per precedence level, every operator has a binding power, and parsing
 * the right operand of an operator stops at the first operator that binds more loosely. Spans of
 * compound nodes are taken from the tokens, so they include parentheses around the operands.
 */
final class Parser
{
    /**
     * How deeply expressions may nest. Enough for any formula a person writes, and it keeps
     * crafted input such as a thousand opening parentheses from exhausting the stack.
     */
    public const int MAX_DEPTH = 100;

    private const string OPERAND = 'a number, a name, true, false or "("';

    /**
     * @var non-empty-list<Token>
     */
    private readonly array $tokens;

    private int $position = 0;

    private int $depth = 0;

    private function __construct(
        private readonly string $expression,
    ) {
        $this->tokens = (new Lexer())->tokenize($expression);
    }

    /**
     * @throws SyntaxError
     */
    public static function parse(string $expression): Node
    {
        $parser = new self($expression);

        if ($parser->peek()->type === TokenType::End) {
            throw SyntaxError::empty($expression);
        }

        $node = $parser->expression(Precedence::Conditional->value);

        if ($parser->peek()->type !== TokenType::End) {
            throw SyntaxError::unexpectedToken($expression, $parser->peek(), 'an operator or the end of the expression');
        }

        return $node;
    }

    /**
     * Parses operators that bind at least as tightly as $minimum.
     */
    private function expression(int $minimum): Node
    {
        if (++$this->depth > self::MAX_DEPTH) {
            throw SyntaxError::tooDeep($this->expression, $this->peek(), self::MAX_DEPTH);
        }

        $start = $this->peek()->span->start;
        $left = $this->prefix($minimum);

        while (true) {
            if ($this->peek()->type === TokenType::Question) {
                if (Precedence::Conditional->value < $minimum) {
                    break;
                }

                $left = $this->conditional($left, $start);

                continue;
            }

            $operator = self::binaryOperator($this->peek()->type);

            if ($operator === null || $operator->precedence()->value < $minimum) {
                break;
            }

            $this->advance();
            $precedence = $operator->precedence()->value;
            $right = $this->expression($operator->isRightAssociative() ? $precedence : $precedence + 1);
            $left = new BinaryOperation($operator, $left, $right, $this->spanFrom($start));

            if (! $operator->isChainable() && self::binaryOperator($this->peek()->type)?->precedence() === $operator->precedence()) {
                throw SyntaxError::chainedComparison($this->expression, $this->peek());
            }
        }

        --$this->depth;

        return $left;
    }

    private function prefix(int $minimum): Node
    {
        $token = $this->advance();

        return match ($token->type) {
            TokenType::Number => $this->number($token),
            TokenType::True => new BooleanLiteral(true, $token->span),
            TokenType::False => new BooleanLiteral(false, $token->span),
            TokenType::Name => $this->peek()->type === TokenType::LeftParenthesis
                ? $this->call($token)
                : new Variable($token->text, $token->span),
            TokenType::LeftParenthesis => $this->group($token),
            TokenType::Minus => $this->unary(UnaryOperator::Negate, $token, Precedence::Prefix),
            TokenType::Plus => $this->unary(UnaryOperator::Identity, $token, Precedence::Prefix),
            TokenType::Not => $minimum <= Precedence::Not->value
                ? $this->unary(UnaryOperator::Not, $token, Precedence::Not)
                : throw SyntaxError::looseNot($this->expression, $token),
            default => throw SyntaxError::unexpectedToken($this->expression, $token, self::OPERAND),
        };
    }

    private function number(Token $token): NumberLiteral
    {
        try {
            return new NumberLiteral(Decimal::of($token->text), $token->span);
        } catch (InvalidNumber $exception) {
            throw SyntaxError::invalidNumber($this->expression, $token->span, $exception->getMessage());
        }
    }

    private function group(Token $opening): Node
    {
        $inner = $this->expression(Precedence::Conditional->value);
        $closing = $this->advance();

        if ($closing->type !== TokenType::RightParenthesis) {
            throw SyntaxError::unclosedParenthesis($this->expression, $opening, $closing);
        }

        return $inner;
    }

    private function call(Token $name): FunctionCall
    {
        $this->advance();
        $arguments = [];

        if ($this->peek()->type === TokenType::RightParenthesis) {
            $this->advance();

            return new FunctionCall($name->text, $arguments, $this->spanFrom($name->span->start));
        }

        do {
            $arguments[] = $this->expression(Precedence::Conditional->value);
            $separator = $this->advance();
        } while ($separator->type === TokenType::Comma);

        if ($separator->type !== TokenType::RightParenthesis) {
            throw SyntaxError::unexpectedToken($this->expression, $separator, sprintf('"," or ")" in the call to %s()', $name->text));
        }

        return new FunctionCall($name->text, $arguments, $this->spanFrom($name->span->start));
    }

    /**
     * condition ? then : else, where else may be another conditional: a ? b : c ? d : e is
     * a ? b : (c ? d : e).
     */
    private function conditional(Node $condition, int $start): Conditional
    {
        $question = $this->advance();
        $then = $this->expression(Precedence::Conditional->value);
        $colon = $this->advance();

        if ($colon->type !== TokenType::Colon) {
            throw SyntaxError::missingColon($this->expression, $question, $colon);
        }

        $else = $this->expression(Precedence::Conditional->value);

        return new Conditional($condition, $then, $else, $this->spanFrom($start));
    }

    private function unary(UnaryOperator $operator, Token $token, Precedence $precedence): UnaryOperation
    {
        $operand = $this->expression($precedence->value);

        return new UnaryOperation($operator, $operand, $this->spanFrom($token->span->start));
    }

    private static function binaryOperator(TokenType $type): ?BinaryOperator
    {
        return match ($type) {
            TokenType::Plus => BinaryOperator::Add,
            TokenType::Minus => BinaryOperator::Subtract,
            TokenType::Star => BinaryOperator::Multiply,
            TokenType::Slash => BinaryOperator::Divide,
            TokenType::Percent => BinaryOperator::Remainder,
            TokenType::Caret => BinaryOperator::Power,
            TokenType::Equal => BinaryOperator::Equal,
            TokenType::NotEqual => BinaryOperator::NotEqual,
            TokenType::Less => BinaryOperator::Less,
            TokenType::LessOrEqual => BinaryOperator::LessOrEqual,
            TokenType::Greater => BinaryOperator::Greater,
            TokenType::GreaterOrEqual => BinaryOperator::GreaterOrEqual,
            TokenType::And => BinaryOperator::And,
            TokenType::Or => BinaryOperator::Or,
            default => null,
        };
    }

    /**
     * From $start to the end of the last token consumed.
     */
    private function spanFrom(int $start): Span
    {
        return new Span($start, $this->token($this->position - 1)->span->end);
    }

    /**
     * @phpstan-impure
     */
    private function peek(): Token
    {
        return $this->token($this->position);
    }

    /**
     * Consumes the current token. The End token is never consumed, so there always is a current one.
     */
    private function advance(): Token
    {
        $token = $this->token($this->position);

        if ($token->type !== TokenType::End) {
            ++$this->position;
        }

        return $token;
    }

    private function token(int $index): Token
    {
        return $this->tokens[$index] ?? throw new LogicException(sprintf('No token at %d.', $index));
    }
}
