<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Number;

/**
 * How to drop digits that do not fit the requested scale.
 *
 * The package's own enum rather than brick/math's, so the arithmetic backend stays an
 * implementation detail of Decimal.
 */
enum RoundingMode
{
    /**
     * Asserts that no rounding is needed and throws RoundingNecessary otherwise.
     */
    case Unnecessary;

    /**
     * Away from zero: 1.21 → 1.3, -1.21 → -1.3.
     */
    case Up;

    /**
     * Towards zero, that is truncation: 1.29 → 1.2, -1.29 → -1.2.
     */
    case Down;

    /**
     * Towards positive infinity: 1.21 → 1.3, -1.29 → -1.2.
     */
    case Ceiling;

    /**
     * Towards negative infinity: 1.29 → 1.2, -1.21 → -1.3.
     */
    case Floor;

    /**
     * To the nearest neighbour, ties away from zero: 1.25 → 1.3, -1.25 → -1.3. What most people
     * expect from "rounding".
     */
    case HalfUp;

    /**
     * To the nearest neighbour, ties towards zero: 1.25 → 1.2, -1.25 → -1.2.
     */
    case HalfDown;

    /**
     * To the nearest neighbour, ties towards positive infinity: 1.25 → 1.3, -1.25 → -1.2.
     */
    case HalfCeiling;

    /**
     * To the nearest neighbour, ties towards negative infinity: 1.25 → 1.2, -1.25 → -1.3.
     */
    case HalfFloor;

    /**
     * To the nearest neighbour, ties to the even digit: 1.25 → 1.2, 1.35 → 1.4. Banker's
     * rounding; it does not drift upwards over many operations.
     */
    case HalfEven;
}
