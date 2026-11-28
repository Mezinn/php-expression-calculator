<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

use Mezinn\ExpressionCalculator\Money\Money;
use Mezinn\ExpressionCalculator\Number\Decimal;
use Mezinn\ExpressionCalculator\Number\InvalidNumber;

/**
 * The values of the variables of one evaluation, checked and converted up front.
 *
 * Numbers may be passed as numeric strings, ints or Decimals. Floats are refused: 0.1 as a float
 * is 0.1000000000000000055511151231257827, and an exact calculator would faithfully keep that.
 */
final readonly class Variables
{
    private const array KEYWORDS = ['and', 'or', 'not', 'true', 'false'];

    /**
     * @param array<string, Decimal|Money|bool> $values
     */
    private function __construct(
        private array $values,
    ) {}

    /**
     * @param array<mixed> $values variable names to values
     *
     * @throws InvalidVariable
     */
    public static function from(array $values): self
    {
        $checked = [];

        foreach ($values as $name => $value) {
            if (! is_string($name) || preg_match('/^[A-Za-z_]\w*$/D', $name) !== 1 || in_array($name, self::KEYWORDS, true)) {
                throw InvalidVariable::invalidName($name);
            }

            $checked[$name] = self::convert($name, $value);
        }

        return new self($checked);
    }

    public function get(string $name): Decimal|Money|bool|null
    {
        return $this->values[$name] ?? null;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->values);
    }

    private static function convert(string $name, mixed $value): Decimal|Money|bool
    {
        try {
            return match (true) {
                $value instanceof Decimal, $value instanceof Money, is_bool($value) => $value,
                is_int($value), is_string($value) => Decimal::of($value),
                is_float($value) => throw InvalidVariable::float($name),
                default => throw InvalidVariable::unsupportedType($name, get_debug_type($value)),
            };
        } catch (InvalidNumber $error) {
            throw InvalidVariable::notANumber($name, $error);
        }
    }
}
