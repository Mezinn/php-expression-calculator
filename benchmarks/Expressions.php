<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Benchmarks;

use Mezinn\ExpressionCalculator\Money\Money;

/**
 * The expressions and variables the benchmarks share.
 */
final class Expressions
{
    public const string SHORT = 'price * qty';

    public const string INVOICE = 'round((price * qty) * (1 + vat) - discount, 2)';

    public const string RULE = 'vip and total >= 100 ? round(total * (1 - min(0.15, 0.05 + years * 0.01)), 2)'
        . ' : total < 20 ? total + shipping : max(total - coupon, 0)';

    /**
     * @return array{price: string, qty: string, vat: string, discount: string}
     */
    public static function numbers(): array
    {
        return ['price' => '19.99', 'qty' => '3', 'vat' => '0.19', 'discount' => '5'];
    }

    /**
     * @return array<string, bool|string>
     */
    public static function rule(): array
    {
        return ['vip' => true, 'total' => '149.90', 'years' => '4', 'shipping' => '4.90', 'coupon' => '10'];
    }

    /**
     * @return array<string, Money|string>
     */
    public static function money(): array
    {
        return ['price' => Money::of('19.99', 'EUR'), 'qty' => '3', 'vat' => '0.19', 'discount' => Money::of('5', 'EUR')];
    }
}
