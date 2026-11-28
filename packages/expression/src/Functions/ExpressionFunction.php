<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Functions;

use Closure;
use LogicException;
use Mezinn\ExpressionCalculator\Exception\CalculatorException;
use Mezinn\Money\Money;
use Mezinn\Money\MoneyException;
use Mezinn\Number\Decimal;
use Mezinn\Number\MathContext;
use Mezinn\Number\NumberException;
use ReflectionFunction;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;

/**
 * A function that expressions can call, defined by a typed closure:
 *
 *     ExpressionFunction::fromClosure('vat', fn(Money $net, Decimal $rate): Money => $net->multipliedBy($rate));
 *
 * The signature is read once, when the function is created. Parameters may be Decimal, Money,
 * bool or a union of them, or int for whole numbers; optional and variadic parameters work as in
 * PHP. A first parameter typed MathContext receives the calculator's precision and is not an
 * argument in expressions.
 */
final readonly class ExpressionFunction
{
    private const array KEYWORDS = ['and', 'or', 'not', 'true', 'false'];

    private const array TYPES = [
        Decimal::class => Type::Number,
        Money::class => Type::Money,
        'bool' => Type::Boolean,
    ];

    /**
     * @param list<Parameter> $parameters
     */
    private function __construct(
        public string $name,
        private Closure $implementation,
        private array $parameters,
        private bool $wantsContext,
    ) {}

    /**
     * @throws InvalidFunction if the name or the signature is not supported
     */
    public static function fromClosure(string $name, Closure $implementation): self
    {
        if (preg_match('/^[A-Za-z_]\w*$/D', $name) !== 1 || in_array($name, self::KEYWORDS, true)) {
            throw InvalidFunction::invalidName($name);
        }

        $reflection = new ReflectionFunction($implementation);
        $parameters = $reflection->getParameters();
        $first = $parameters[0] ?? null;
        $wantsContext = $first !== null && self::typeName($first->getType()) === MathContext::class;

        if ($wantsContext) {
            array_shift($parameters);
        }

        self::assertReturnType($name, $reflection->getReturnType());

        return new self(
            $name,
            $implementation,
            array_map(static fn(ReflectionParameter $parameter): Parameter => self::parameter($name, $parameter), $parameters),
            $wantsContext,
        );
    }

    public function minArguments(): int
    {
        return count(array_filter($this->parameters, static fn(Parameter $parameter): bool => ! $parameter->optional && ! $parameter->variadic));
    }

    /**
     * @return int|null null when the last parameter is variadic
     */
    public function maxArguments(): ?int
    {
        $last = $this->parameters[array_key_last($this->parameters) ?? 0] ?? null;

        return $last !== null && $last->variadic ? null : count($this->parameters);
    }

    public function acceptsArgumentCount(int $count): bool
    {
        $max = $this->maxArguments();

        return $count >= $this->minArguments() && ($max === null || $count <= $max);
    }

    /**
     * "no arguments", "exactly 1 argument", "1 to 2 arguments", "at least 1 argument".
     */
    public function describeArity(): string
    {
        $min = $this->minArguments();
        $max = $this->maxArguments();
        $noun = static fn(int $count): string => $count === 1 ? 'argument' : 'arguments';

        return match (true) {
            $max === null => sprintf('at least %d %s', $min, $noun($min)),
            $max === 0 => 'no arguments',
            $min === $max => sprintf('exactly %d %s', $min, $noun($min)),
            default => sprintf('%d to %d arguments', $min, $max),
        };
    }

    /**
     * Calls the function. The caller checks the number of arguments first.
     *
     * @param list<Decimal|Money|bool> $arguments
     *
     * @throws InvalidArgument if an argument has the wrong type
     * @throws CalculatorException|MoneyException|NumberException from the implementation, such as FunctionError or DivisionByZero
     */
    public function call(array $arguments, MathContext $context): Decimal|Money|bool
    {
        if (! $this->acceptsArgumentCount(count($arguments))) {
            throw new LogicException(sprintf('%s() takes %s, %d given.', $this->name, $this->describeArity(), count($arguments)));
        }

        $values = $this->wantsContext ? [$context] : [];
        foreach ($arguments as $index => $argument) {
            $values[] = $this->convert($index, $argument);
        }

        $result = ($this->implementation)(...$values);

        if (! $result instanceof Decimal && ! $result instanceof Money && ! is_bool($result)) {
            throw new LogicException(sprintf('%s() returned %s despite its return type.', $this->name, get_debug_type($result)));
        }

        return $result;
    }

    private function convert(int $index, Decimal|Money|bool $argument): Decimal|Money|bool|int
    {
        $parameter = $this->parameterAt($index);

        if (! $parameter->accepts($argument)) {
            throw InvalidArgument::forParameter($this->name, $index, $parameter, Type::describe($argument));
        }

        return $parameter->types === [Type::Integer] && $argument instanceof Decimal ? $argument->toInt() : $argument;
    }

    private function parameterAt(int $index): Parameter
    {
        $parameter = $this->parameters[$index] ?? $this->parameters[array_key_last($this->parameters) ?? 0] ?? null;

        if ($parameter === null) {
            throw new LogicException(sprintf('%s() has no parameter %d.', $this->name, $index + 1));
        }

        return $parameter;
    }

    private static function parameter(string $function, ReflectionParameter $parameter): Parameter
    {
        $name = $parameter->getName();
        $type = $parameter->getType();

        if ($parameter->isPassedByReference()) {
            throw InvalidFunction::byReference($function, $name);
        }

        if ($type === null || $type instanceof ReflectionIntersectionType) {
            throw InvalidFunction::unsupportedParameter($function, $name, (string) $type);
        }

        $optional = $parameter->isOptional() && ! $parameter->isVariadic();

        if ($type->allowsNull() && (! $optional || $parameter->getDefaultValue() !== null)) {
            throw InvalidFunction::nullableParameter($function, $name);
        }

        if ($type instanceof ReflectionNamedType && $type->getName() === 'int') {
            return new Parameter($name, [Type::Integer], $optional, $parameter->isVariadic());
        }

        $types = [];
        foreach (self::namedTypes($type) as $named) {
            $types[] = self::TYPES[$named] ?? throw InvalidFunction::unsupportedParameter($function, $name, (string) $type);
        }

        return new Parameter($name, $types, $optional, $parameter->isVariadic());
    }

    private static function assertReturnType(string $function, ?ReflectionType $type): void
    {
        if ($type === null || $type instanceof ReflectionIntersectionType || $type->allowsNull()) {
            throw InvalidFunction::unsupportedReturnType($function, (string) $type);
        }

        foreach (self::namedTypes($type) as $named) {
            if (! isset(self::TYPES[$named])) {
                throw InvalidFunction::unsupportedReturnType($function, (string) $type);
            }
        }
    }

    /**
     * @return non-empty-list<string> the names in a type, without null
     */
    private static function namedTypes(ReflectionType $type): array
    {
        $types = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        $names = [];

        foreach ($types as $named) {
            $name = $named instanceof ReflectionNamedType ? $named->getName() : (string) $named;

            if ($name !== 'null') {
                $names[] = $name;
            }
        }

        return $names === [] ? ['null'] : $names;
    }

    private static function typeName(?ReflectionType $type): ?string
    {
        return $type instanceof ReflectionNamedType ? $type->getName() : null;
    }
}
