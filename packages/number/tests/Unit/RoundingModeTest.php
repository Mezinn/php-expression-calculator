<?php

declare(strict_types=1);

use Mezinn\Number\RoundingMode;
use Mezinn\Number\RoundingNecessary;

/*
 * The classic table from java.math.RoundingMode, plus the two modes that break ties towards an
 * infinity. Each value is described the way roundsAwayFromZero() sees it: its sign, how the
 * dropped fraction compares with one half, and whether the truncated value is odd.
 */
$values = [
    '5.5' => [1, 0, true],
    '2.5' => [1, 0, false],
    '1.6' => [1, 1, true],
    '1.1' => [1, -1, true],
    '-1.1' => [-1, -1, true],
    '-1.6' => [-1, 1, true],
    '-2.5' => [-1, 0, false],
    '-5.5' => [-1, 0, true],
];

$expected = [
    //            5.5  2.5  1.6  1.1  -1.1 -1.6 -2.5 -5.5
    'Up' => ['6', '3', '2', '2', '-2', '-2', '-3', '-6'],
    'Down' => ['5', '2', '1', '1', '-1', '-1', '-2', '-5'],
    'Ceiling' => ['6', '3', '2', '2', '-1', '-1', '-2', '-5'],
    'Floor' => ['5', '2', '1', '1', '-2', '-2', '-3', '-6'],
    'HalfUp' => ['6', '3', '2', '1', '-1', '-2', '-3', '-6'],
    'HalfDown' => ['5', '2', '2', '1', '-1', '-2', '-2', '-5'],
    'HalfCeiling' => ['6', '3', '2', '1', '-1', '-2', '-2', '-5'],
    'HalfFloor' => ['5', '2', '2', '1', '-1', '-2', '-3', '-6'],
    'HalfEven' => ['6', '2', '2', '1', '-1', '-2', '-2', '-6'],
];

$cases = [];
foreach ($expected as $mode => $results) {
    foreach (array_keys($values) as $index => $value) {
        [$sign, $half, $odd] = $values[$value];
        $truncated = (int) $value;
        $away = $results[$index] !== (string) $truncated;
        $cases["{$value} {$mode}"] = [constant(RoundingMode::class . '::' . $mode), $sign, $half, $odd, $away];
    }
}

it('decides like every other decimal library', function (RoundingMode $mode, int $sign, int $half, bool $odd, bool $away): void {
    expect($mode->roundsAwayFromZero($sign, $half, $odd))->toBe($away);
})->with($cases);

it('refuses to decide for Unnecessary', function (): void {
    expect(fn(): bool => RoundingMode::Unnecessary->roundsAwayFromZero(1, 0, false))
        ->toThrow(RoundingNecessary::class, 'The result is inexact, and the rounding mode is Unnecessary.');
});
