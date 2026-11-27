<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

/**
 * The functions expressions may call, by name. Immutable: with() returns a new registry.
 */
final readonly class FunctionRegistry
{
    /**
     * @param array<string, ExpressionFunction> $functions
     */
    private function __construct(
        private array $functions,
    ) {}

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * Adds a function, replacing any function of the same name.
     */
    public function with(ExpressionFunction $function): self
    {
        return new self([$function->name => $function] + $this->functions);
    }

    public function get(string $name): ?ExpressionFunction
    {
        return $this->functions[$name] ?? null;
    }

    /**
     * @return list<string> sorted
     */
    public function names(): array
    {
        $names = array_map(strval(...), array_keys($this->functions));
        sort($names);

        return $names;
    }
}
