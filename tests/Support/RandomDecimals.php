<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Tests\Support;

use Mezinn\ExpressionCalculator\Number\Decimal;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Random decimals from a seed: either sign, up to 12 integer digits, up to 8 decimal places, with
 * zero and small numbers more likely than a uniform draw would make them.
 */
final readonly class RandomDecimals
{
    private Randomizer $random;

    public function __construct(int $seed)
    {
        $this->random = new Randomizer(new Mt19937($seed));
    }

    public function string(): string
    {
        if ($this->random->getInt(0, 9) === 0) {
            return '0';
        }

        $integer = (string) $this->random->getInt(0, 10 ** $this->random->getInt(0, 12));
        $scale = $this->random->getInt(0, 8);
        $fraction = $scale === 0 ? '' : '.' . mb_str_pad((string) $this->random->getInt(0, 10 ** $scale - 1), $scale, '0', STR_PAD_LEFT);
        $sign = $this->random->getInt(0, 1) === 1 ? '-' : '';

        return $sign . $integer . $fraction;
    }

    public function decimal(): Decimal
    {
        return Decimal::of($this->string());
    }

    public function nonZero(): Decimal
    {
        do {
            $decimal = $this->decimal();
        } while ($decimal->isZero());

        return $decimal;
    }

    public function int(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }
}
