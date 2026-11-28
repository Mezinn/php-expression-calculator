<?php

declare(strict_types=1);

namespace Mezinn\Number\Tests\Support;

use LogicException;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Random canonical integer strings from a seed. Besides random digits, it favours the shapes
 * that break bignum code: runs of nines, powers of ten, and their neighbours, which sit on the
 * boundaries of nine-digit limbs.
 */
final readonly class RandomIntegers
{
    private Randomizer $random;

    public function __construct(int $seed)
    {
        $this->random = new Randomizer(new Mt19937($seed));
    }

    /**
     * @return numeric-string
     */
    public function integer(int $maxDigits = 120): string
    {
        $digits = $this->random->getInt(1, $maxDigits);

        $magnitude = match ($this->random->getInt(0, 5)) {
            0 => str_repeat('9', $digits),
            1 => '1' . str_repeat('0', $digits - 1),
            2 => '1' . str_repeat('0', $digits - 1) . '1',
            3 => (string) $this->random->getInt(0, 9),
            default => $this->random->getInt(1, 9) . $this->digits($digits - 1),
        };

        return self::signed($this->random->getInt(0, 1) === 1, $magnitude);
    }

    /**
     * @return numeric-string
     */
    public function nonZero(int $maxDigits = 120): string
    {
        do {
            $integer = $this->integer($maxDigits);
        } while ($integer === '0');

        return $integer;
    }

    /**
     * @return numeric-string
     */
    public function natural(int $maxDigits = 120): string
    {
        $integer = $this->integer($maxDigits);

        return str_starts_with($integer, '-') ? self::signed(false, mb_substr($integer, 1)) : $integer;
    }

    public function int(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }

    private function digits(int $count): string
    {
        $digits = '';
        for ($i = 0; $i < $count; ++$i) {
            $digits .= $this->random->getInt(0, 9);
        }

        return $digits;
    }

    /**
     * @return numeric-string
     */
    private static function signed(bool $negative, string $magnitude): string
    {
        $number = $negative && $magnitude !== '0' ? '-' . $magnitude : $magnitude;

        return is_numeric($number) ? $number : throw new LogicException("Not a number: {$number}");
    }
}
