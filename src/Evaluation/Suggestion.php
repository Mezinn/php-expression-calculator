<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Evaluation;

/**
 * Finds the name someone probably meant, for "Did you mean ...?" hints.
 */
final class Suggestion
{
    /**
     * @param list<string> $candidates
     */
    public static function hint(string $name, array $candidates): ?string
    {
        $closest = null;
        $closestDistance = PHP_INT_MAX;

        foreach ($candidates as $candidate) {
            $distance = levenshtein(mb_strtolower($name), mb_strtolower($candidate));

            if ($distance < $closestDistance) {
                $closest = $candidate;
                $closestDistance = $distance;
            }
        }

        // About half of a short name may differ, so "qyt" finds "qty" but "x" does not find "y".
        $tolerance = min(3, intdiv(mb_strlen($name) + 1, 2));

        return $closest !== null && mb_strlen($name) > 1 && $closestDistance <= $tolerance
            ? sprintf('Did you mean "%s"?', $closest)
            : null;
    }
}
