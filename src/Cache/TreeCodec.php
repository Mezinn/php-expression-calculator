<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Cache;

use JsonException;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\InvalidNumber;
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
use Mezinn\ExpressionCalculator\Syntax\Span;

/**
 * Writes trees as compact JSON and reads them back, validating every field.
 *
 * Not unserialize(): a cache shared with other code must never be able to make the calculator
 * instantiate arbitrary classes. Each entry also holds its expression and a format version, so
 * a hash collision or an entry from another release reads as a miss rather than a wrong tree.
 *
 * @implements NodeVisitor<list<mixed>>
 */
final readonly class TreeCodec implements NodeVisitor
{
    public const int VERSION = 1;

    /**
     * Trees of long left-associative chains such as 1 + 1 + ... nest one level per operator.
     */
    private const int MAX_JSON_DEPTH = 100_000;

    /**
     * @throws JsonException
     */
    public function encode(string $expression, Node $tree): string
    {
        return json_encode(
            ['version' => self::VERSION, 'expression' => $expression, 'tree' => $tree->accept($this)],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            self::MAX_JSON_DEPTH,
        );
    }

    /**
     * @throws InvalidCacheEntry
     */
    public function decode(string $expression, string $entry): Node
    {
        try {
            $data = json_decode($entry, true, self::MAX_JSON_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw InvalidCacheEntry::because('not JSON', $error);
        }

        if (! is_array($data) || ($data['version'] ?? null) !== self::VERSION) {
            throw InvalidCacheEntry::because('written by another version');
        }

        if (($data['expression'] ?? null) !== $expression) {
            throw InvalidCacheEntry::because('it belongs to another expression');
        }

        return $this->node($data['tree'] ?? null);
    }

    public function visitNumber(NumberLiteral $node): array
    {
        return ['n', $node->value->toString(), ...self::span($node)];
    }

    public function visitBoolean(BooleanLiteral $node): array
    {
        return ['b', $node->value, ...self::span($node)];
    }

    public function visitVariable(Variable $node): array
    {
        return ['v', $node->name, ...self::span($node)];
    }

    public function visitUnary(UnaryOperation $node): array
    {
        return ['u', $node->operator->name, $node->operand->accept($this), ...self::span($node)];
    }

    public function visitBinary(BinaryOperation $node): array
    {
        return ['o', $node->operator->name, $node->left->accept($this), $node->right->accept($this), ...self::span($node)];
    }

    public function visitConditional(Conditional $node): array
    {
        return ['c', $node->condition->accept($this), $node->then->accept($this), $node->else->accept($this), ...self::span($node)];
    }

    public function visitCall(FunctionCall $node): array
    {
        return [
            'f',
            $node->name,
            array_map(fn(Node $argument): array => $argument->accept($this), $node->arguments),
            ...self::span($node),
        ];
    }

    /**
     * @return array{int, int}
     */
    private static function span(Node $node): array
    {
        return [$node->span()->start, $node->span()->end];
    }

    private function node(mixed $data): Node
    {
        if (! is_array($data) || ! array_is_list($data) || $data === []) {
            throw InvalidCacheEntry::because('a node is not a list');
        }

        return match ($data[0]) {
            'n' => new NumberLiteral(self::number($data, 1), self::spanAt($data, 2)),
            'b' => new BooleanLiteral(self::boolean($data, 1), self::spanAt($data, 2)),
            'v' => new Variable(self::string($data, 1), self::spanAt($data, 2)),
            'u' => new UnaryOperation(self::unaryOperator($data, 1), $this->node($data[2] ?? null), self::spanAt($data, 3)),
            'o' => new BinaryOperation(self::binaryOperator($data, 1), $this->node($data[2] ?? null), $this->node($data[3] ?? null), self::spanAt($data, 4)),
            'c' => new Conditional($this->node($data[1] ?? null), $this->node($data[2] ?? null), $this->node($data[3] ?? null), self::spanAt($data, 4)),
            'f' => new FunctionCall(self::string($data, 1), $this->nodes($data[2] ?? null), self::spanAt($data, 3)),
            default => throw InvalidCacheEntry::because('unknown kind of node'),
        };
    }

    /**
     * @return list<Node>
     */
    private function nodes(mixed $data): array
    {
        if (! is_array($data) || ! array_is_list($data)) {
            throw InvalidCacheEntry::because('arguments are not a list');
        }

        return array_map(fn(mixed $node): Node => $this->node($node), $data);
    }

    /**
     * @param list<mixed> $data
     */
    private static function number(array $data, int $index): Decimal
    {
        try {
            return Decimal::of(self::string($data, $index));
        } catch (InvalidNumber $error) {
            throw InvalidCacheEntry::because('a number is malformed', $error);
        }
    }

    /**
     * @param list<mixed> $data
     */
    private static function string(array $data, int $index): string
    {
        $value = $data[$index] ?? null;

        return is_string($value) ? $value : throw InvalidCacheEntry::because('a string is missing');
    }

    /**
     * @param list<mixed> $data
     */
    private static function boolean(array $data, int $index): bool
    {
        $value = $data[$index] ?? null;

        return is_bool($value) ? $value : throw InvalidCacheEntry::because('a boolean is missing');
    }

    /**
     * @param list<mixed> $data
     */
    private static function spanAt(array $data, int $index): Span
    {
        $start = $data[$index] ?? null;
        $end = $data[$index + 1] ?? null;

        if (! is_int($start) || ! is_int($end) || $start < 0 || $end < $start) {
            throw InvalidCacheEntry::because('a span is malformed');
        }

        return new Span($start, $end);
    }

    /**
     * @param list<mixed> $data
     */
    private static function unaryOperator(array $data, int $index): UnaryOperator
    {
        $name = self::string($data, $index);

        foreach (UnaryOperator::cases() as $operator) {
            if ($operator->name === $name) {
                return $operator;
            }
        }

        throw InvalidCacheEntry::because('unknown operator');
    }

    /**
     * @param list<mixed> $data
     */
    private static function binaryOperator(array $data, int $index): BinaryOperator
    {
        $name = self::string($data, $index);

        foreach (BinaryOperator::cases() as $operator) {
            if ($operator->name === $name) {
                return $operator;
            }
        }

        throw InvalidCacheEntry::because('unknown operator');
    }
}
