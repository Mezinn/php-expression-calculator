<?php

declare(strict_types=1);

namespace Mezinn\Number\Engine;

/**
 * Integer arithmetic in plain PHP, for when neither GMP nor BCMath is loaded.
 *
 * A magnitude is a list of limbs of nine decimal digits, least significant first, so that the
 * product of two limbs plus a carry always fits a 64-bit integer. Multiplication is the
 * schoolbook method; division is Knuth's algorithm D (The Art of Computer Programming, volume 2,
 * section 4.3.1); square roots use Newton's method.
 *
 * @phpstan-type Limbs non-empty-list<int>
 */
final readonly class NativeCalculator implements Calculator
{
    private const int BASE = 1_000_000_000;

    private const int LIMB_DIGITS = 9;

    /**
     * @throws UnsupportedPlatform on 32-bit PHP
     */
    public function __construct()
    {
        if (PHP_INT_SIZE < 8) {
            throw UnsupportedPlatform::requires64Bits();
        }
    }

    public function add(string $a, string $b): string
    {
        [$aNegative, $aLimbs] = self::parse($a);
        [$bNegative, $bLimbs] = self::parse($b);

        if ($aNegative === $bNegative) {
            return self::format($aNegative, self::addMagnitudes($aLimbs, $bLimbs));
        }

        return match (self::compareMagnitudes($aLimbs, $bLimbs)) {
            0 => '0',
            1 => self::format($aNegative, self::subtractMagnitudes($aLimbs, $bLimbs)),
            -1 => self::format($bNegative, self::subtractMagnitudes($bLimbs, $aLimbs)),
        };
    }

    public function subtract(string $a, string $b): string
    {
        return $this->add($a, self::negate($b));
    }

    public function multiply(string $a, string $b): string
    {
        [$aNegative, $aLimbs] = self::parse($a);
        [$bNegative, $bLimbs] = self::parse($b);

        return self::format($aNegative !== $bNegative, self::multiplyMagnitudes($aLimbs, $bLimbs));
    }

    public function divide(string $a, string $b): array
    {
        [$aNegative, $aLimbs] = self::parse($a);
        [$bNegative, $bLimbs] = self::parse($b);
        [$quotient, $remainder] = self::divideMagnitudes($aLimbs, $bLimbs);

        return [self::format($aNegative !== $bNegative, $quotient), self::format($aNegative, $remainder)];
    }

    public function power(string $base, int $exponent): string
    {
        [$negative, $limbs] = self::parse($base);
        $result = [1];

        // Square-and-multiply, from the least significant bit of the exponent up.
        for ($bits = $exponent; $bits > 0; $bits >>= 1) {
            if (($bits & 1) === 1) {
                $result = self::multiplyMagnitudes($result, $limbs);
            }

            if ($bits > 1) {
                $limbs = self::multiplyMagnitudes($limbs, $limbs);
            }
        }

        return self::format($negative && $exponent % 2 === 1, $result);
    }

    public function squareRoot(string $a): string
    {
        [, $limbs] = self::parse($a);

        if ($limbs === [0]) {
            return '0';
        }

        // Start above the root, 10 ^ ceil(digits / 2), and step down: Newton's method on integers
        // decreases strictly until it reaches the floor of the root.
        $root = self::parse('1' . str_repeat('0', intdiv(mb_strlen($a) + 1, 2)))[1];

        while (true) {
            [$quotient] = self::divideMagnitudes($limbs, $root);
            [$next] = self::divideBySmall(self::addMagnitudes($root, $quotient), 2);

            if (self::compareMagnitudes($next, $root) >= 0) {
                return self::format(false, $root);
            }

            $root = $next;
        }
    }

    public function compare(string $a, string $b): int
    {
        [$aNegative, $aLimbs] = self::parse($a);
        [$bNegative, $bLimbs] = self::parse($b);

        if ($aNegative !== $bNegative) {
            return $aNegative ? -1 : 1;
        }

        $comparison = self::compareMagnitudes($aLimbs, $bLimbs);

        return $aNegative ? -$comparison : $comparison;
    }

    /**
     * @return array{bool, Limbs}
     */
    private static function parse(string $number): array
    {
        $negative = str_starts_with($number, '-');
        $digits = $negative ? mb_substr($number, 1) : $number;
        $padded = str_repeat('0', (self::LIMB_DIGITS - mb_strlen($digits) % self::LIMB_DIGITS) % self::LIMB_DIGITS) . $digits;

        /** @var Limbs $limbs */
        $limbs = array_reverse(array_map(intval(...), explode(',', chunk_split($padded, self::LIMB_DIGITS, ','), -1)));

        return [$negative, $limbs];
    }

    /**
     * @param Limbs $limbs
     *
     * @return numeric-string
     */
    private static function format(bool $negative, array $limbs): string
    {
        $limbs = self::trim($limbs);
        $digits = (string) array_pop($limbs);

        foreach (array_reverse($limbs) as $limb) {
            $digits .= sprintf('%09d', $limb);
        }

        return NumericString::of($negative && $digits !== '0' ? '-' . $digits : $digits);
    }

    /**
     * @param numeric-string $number
     *
     * @return numeric-string
     */
    private static function negate(string $number): string
    {
        return NumericString::of(match (true) {
            $number === '0' => '0',
            str_starts_with($number, '-') => mb_substr($number, 1),
            default => '-' . $number,
        });
    }

    /**
     * Drops leading zero limbs; zero is a single zero limb.
     *
     * @param array<int, int> $limbs indexed from zero
     *
     * @return Limbs
     */
    private static function trim(array $limbs): array
    {
        $limbs = array_values($limbs);

        while (count($limbs) > 1 && $limbs[count($limbs) - 1] === 0) {
            array_pop($limbs);
        }

        return $limbs === [] ? [0] : $limbs;
    }

    /**
     * @param Limbs $a
     * @param Limbs $b
     *
     * @return -1|0|1
     */
    private static function compareMagnitudes(array $a, array $b): int
    {
        if (count($a) !== count($b)) {
            return count($a) <=> count($b);
        }

        for ($i = count($a) - 1; $i >= 0; --$i) {
            if ($a[$i] !== $b[$i]) {
                return $a[$i] <=> $b[$i];
            }
        }

        return 0;
    }

    /**
     * @param Limbs $a
     * @param Limbs $b
     *
     * @return Limbs
     */
    private static function addMagnitudes(array $a, array $b): array
    {
        $sum = [];
        $carry = 0;

        for ($i = 0, $length = max(count($a), count($b)); $i < $length; ++$i) {
            $limb = ($a[$i] ?? 0) + ($b[$i] ?? 0) + $carry;
            $carry = $limb >= self::BASE ? 1 : 0;
            $sum[] = $limb - $carry * self::BASE;
        }

        if ($carry === 1) {
            $sum[] = 1;
        }

        return self::trim($sum);
    }

    /**
     * @param Limbs $a not smaller than $b
     * @param Limbs $b
     *
     * @return Limbs
     */
    private static function subtractMagnitudes(array $a, array $b): array
    {
        $difference = [];
        $borrow = 0;

        foreach ($a as $i => $limb) {
            $limb -= ($b[$i] ?? 0) + $borrow;
            $borrow = $limb < 0 ? 1 : 0;
            $difference[] = $limb + $borrow * self::BASE;
        }

        return self::trim($difference);
    }

    /**
     * @param Limbs $a
     * @param Limbs $b
     *
     * @return Limbs
     */
    private static function multiplyMagnitudes(array $a, array $b): array
    {
        if ($a === [0] || $b === [0]) {
            return [0];
        }

        $product = array_fill(0, count($a) + count($b), 0);

        foreach ($a as $i => $aLimb) {
            $carry = 0;

            foreach ($b as $j => $bLimb) {
                // At most (10^9 - 1)^2 + 2 * (10^9 - 1), well within a 64-bit integer.
                $limb = $product[$i + $j] + $aLimb * $bLimb + $carry;
                $carry = intdiv($limb, self::BASE);
                $product[$i + $j] = $limb % self::BASE;
            }

            $product[$i + count($b)] += $carry;
        }

        return self::trim($product);
    }

    /**
     * @param Limbs $a
     * @param positive-int $divisor
     *
     * @return Limbs
     */
    private static function multiplyBySmall(array $a, int $divisor): array
    {
        $product = [];
        $carry = 0;

        foreach ($a as $limb) {
            $limb = $limb * $divisor + $carry;
            $carry = intdiv($limb, self::BASE);
            $product[] = $limb % self::BASE;
        }

        $product[] = $carry;

        return self::trim($product);
    }

    /**
     * @param Limbs $a
     * @param positive-int $divisor
     *
     * @return array{Limbs, int}
     */
    private static function divideBySmall(array $a, int $divisor): array
    {
        $quotient = array_fill(0, count($a), 0);
        $remainder = 0;

        for ($i = count($a) - 1; $i >= 0; --$i) {
            $current = $remainder * self::BASE + $a[$i];
            $quotient[$i] = intdiv($current, $divisor);
            $remainder = $current % $divisor;
        }

        return [self::trim($quotient), $remainder];
    }

    /**
     * @param Limbs $a
     * @param Limbs $b not zero
     *
     * @return array{Limbs, Limbs}
     */
    private static function divideMagnitudes(array $a, array $b): array
    {
        if (self::compareMagnitudes($a, $b) < 0) {
            return [[0], $a];
        }

        if (count($b) === 1) {
            [$quotient, $remainder] = self::divideBySmall($a, max(1, $b[0]));

            return [$quotient, self::trim([$remainder])];
        }

        return self::divideLong($a, $b);
    }

    /**
     * Knuth's algorithm D for divisors of two or more limbs.
     *
     * @param Limbs $a
     * @param Limbs $b
     *
     * @return array{Limbs, Limbs}
     */
    private static function divideLong(array $a, array $b): array
    {
        $n = count($b);
        $m = count($a) - $n;

        // D1: scale both so that the divisor's top limb is at least BASE / 2, which keeps each
        // estimated quotient limb at most two above the true one.
        $scale = max(1, intdiv(self::BASE, $b[$n - 1] + 1));
        $u = array_pad(self::multiplyBySmall($a, $scale), $m + $n + 1, 0);
        $v = array_pad(self::multiplyBySmall($b, $scale), $n, 0);
        $quotient = array_fill(0, $m + 1, 0);

        for ($j = $m; $j >= 0; --$j) {
            // D3: estimate the quotient limb from the top two limbs, then correct it.
            $top = $u[$j + $n] * self::BASE + $u[$j + $n - 1];
            $estimate = intdiv($top, $v[$n - 1]);
            $rest = $top % $v[$n - 1];

            while ($estimate >= self::BASE || $estimate * $v[$n - 2] > $rest * self::BASE + $u[$j + $n - 2]) {
                --$estimate;
                $rest += $v[$n - 1];

                if ($rest >= self::BASE) {
                    break;
                }
            }

            // D4: multiply and subtract.
            $carry = 0;
            $borrow = 0;

            for ($i = 0; $i < $n; ++$i) {
                $product = $estimate * $v[$i] + $carry;
                $carry = intdiv($product, self::BASE);
                $limb = $u[$i + $j] - $product % self::BASE - $borrow;
                $borrow = $limb < 0 ? 1 : 0;
                $u[$i + $j] = $limb + $borrow * self::BASE;
            }

            $limb = $u[$j + $n] - $carry - $borrow;
            $u[$j + $n] = $limb < 0 ? $limb + self::BASE : $limb;

            // D6: the estimate was one too large, which is rare; add the divisor back.
            if ($limb < 0) {
                --$estimate;
                $carry = 0;

                for ($i = 0; $i < $n; ++$i) {
                    $sum = $u[$i + $j] + $v[$i] + $carry;
                    $carry = $sum >= self::BASE ? 1 : 0;
                    $u[$i + $j] = $sum - $carry * self::BASE;
                }

                $u[$j + $n] = ($u[$j + $n] + $carry) % self::BASE;
            }

            $quotient[$j] = $estimate;
        }

        // D8: the remainder is what is left of the scaled dividend, scaled back.
        [$remainder] = self::divideBySmall(self::trim(array_slice($u, 0, $n)), $scale);

        return [self::trim($quotient), $remainder];
    }
}
