<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Cache;

use Countable;
use Mezinn\ExpressionCalculator\Syntax\Ast\Node;

/**
 * Keeps the most recently used trees for the lifetime of the process, dropping the least
 * recently used one when full. The default cache of a Calculator; most useful in long-running
 * workers and when one request compiles the same expression many times.
 */
final class InMemoryCache implements Countable, ExpressionCache
{
    public const int DEFAULT_CAPACITY = 1000;

    /**
     * @var array<string, Node> oldest first
     */
    private array $trees = [];

    /**
     * @throws InvalidCapacity if the capacity is less than one
     */
    public function __construct(
        private readonly int $capacity = self::DEFAULT_CAPACITY,
    ) {
        if ($capacity < 1) {
            throw InvalidCapacity::of($capacity);
        }
    }

    public function get(string $expression): ?Node
    {
        $tree = $this->trees[$expression] ?? null;

        if ($tree !== null) {
            // Move to the end: the most recently used.
            unset($this->trees[$expression]);
            $this->trees[$expression] = $tree;
        }

        return $tree;
    }

    public function set(string $expression, Node $tree): void
    {
        unset($this->trees[$expression]);
        $this->trees[$expression] = $tree;

        if (count($this->trees) > $this->capacity) {
            unset($this->trees[array_key_first($this->trees)]);
        }
    }

    public function count(): int
    {
        return count($this->trees);
    }
}
