<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Tests\Support;

use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\BinaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\BooleanLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\Conditional;
use Mezinn\ExpressionCalculator\Syntax\Ast\FunctionCall;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Mezinn\ExpressionCalculator\Syntax\Ast\NumberLiteral;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperation;
use Mezinn\ExpressionCalculator\Syntax\Ast\UnaryOperator;
use Mezinn\ExpressionCalculator\Syntax\Ast\Variable;
use Mezinn\ExpressionCalculator\Syntax\Span;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Builds random, syntactically arbitrary trees from a seed, for property tests of the parser and
 * the printer. The same seed always gives the same tree.
 */
final readonly class RandomTree
{
    private Randomizer $random;

    private Span $span;

    public function __construct(int $seed)
    {
        $this->random = new Randomizer(new Mt19937($seed));
        $this->span = new Span(0, 0);
    }

    public function node(int $depth = 5): Node
    {
        if ($depth === 0 || $this->random->getInt(0, 3) === 0) {
            return $this->leaf();
        }

        return match ($this->random->getInt(0, 9)) {
            0, 1 => new UnaryOperation($this->pick(UnaryOperator::cases()), $this->node($depth - 1), $this->span),
            2 => new Conditional($this->node($depth - 1), $this->node($depth - 1), $this->node($depth - 1), $this->span),
            3 => new FunctionCall(
                $this->pick(['max', 'round', 'f']),
                array_map(fn(): Node => $this->node($depth - 1), range(0, $this->random->getInt(0, 3))),
                $this->span,
            ),
            default => new BinaryOperation($this->pick(BinaryOperator::cases()), $this->node($depth - 1), $this->node($depth - 1), $this->span),
        };
    }

    private function leaf(): Node
    {
        return match ($this->random->getInt(0, 3)) {
            0 => new BooleanLiteral($this->random->getInt(0, 1) === 1, $this->span),
            1 => new Variable($this->pick(['a', 'b', 'price', 'vat']), $this->span),
            default => new NumberLiteral(Decimal::of($this->random->getInt(0, 999) . '.' . $this->random->getInt(0, 99)), $this->span),
        };
    }

    /**
     * @template T
     *
     * @param non-empty-list<T> $items
     *
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[$this->random->getInt(0, count($items) - 1)];
    }
}
