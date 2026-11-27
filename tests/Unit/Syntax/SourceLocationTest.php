<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Syntax\SourceLocation;
use Mezinn\ExpressionCalculator\Syntax\Span;

it('shows the expression with a caret under the span', function (): void {
    expect(SourceLocation::of('(price * qty) * (1 + vat) - discount', new Span(21, 24))->describe('Unknown variable "vat"'))
        ->toBe(<<<'TEXT'
            Unknown variable "vat" at column 22.

                (price * qty) * (1 + vat) - discount
                                     ^^^
            TEXT);
});

it('adds the hint after the location', function (): void {
    expect(SourceLocation::of('a = b', new Span(2, 3))->describe('Unexpected character "="', 'Use "==" to compare.'))
        ->toStartWith('Unexpected character "=" at column 3. Use "==" to compare.');
});

it('drops the full stop of a reason that has one', function (): void {
    expect(SourceLocation::of('1 / 0', new Span(0, 5))->describe('Division by zero.'))
        ->toStartWith('Division by zero at column 1.');
});

it('points just past the end for errors at the end', function (): void {
    expect(SourceLocation::of('1 +', new Span(3, 3))->describe('Unexpected end'))
        ->toEndWith("    1 +\n       ^");
});

it('names the line in multi-line expressions and shows only that line', function (): void {
    $location = SourceLocation::of("price\n  * qty\n  + tax", new Span(18, 21));

    expect($location->line)->toBe(3)
        ->and($location->column)->toBe(5)
        ->and($location->describe('Unknown variable "tax"'))->toBe(<<<'TEXT'
            Unknown variable "tax" at line 3, column 5.

                  + tax
                    ^^^
            TEXT);
});

it('keeps the caret on the first line of a span that continues on the next', function (): void {
    expect(SourceLocation::of("(a +\n b)", new Span(0, 8))->describe('Problem'))
        ->toEndWith("    (a +\n    ^^^^");
});

it('keeps the caret aligned when the line has tabs or control characters', function (): void {
    expect(SourceLocation::of("\t\0x", new Span(2, 3))->describe('Problem'))
        ->toEndWith("      x\n      ^");
});

it('shortens long lines around the span', function (): void {
    $expression = str_repeat('a + ', 30) . 'oops' . str_repeat(' + b', 30);
    $start = mb_strpos($expression, 'oops');
    assert(is_int($start));

    $lines = explode("\n", SourceLocation::of($expression, new Span($start, $start + 4))->describe('Unknown variable "oops"'));

    expect($lines[2])->toStartWith('    …')->toEndWith('…')->toContain('oops')
        ->and(mb_strlen($lines[2]))->toBe(4 + 1 + 72 + 1)
        ->and(mb_strpos($lines[3], '^^^^'))->toBe(mb_strpos($lines[2], 'oops'));
});

it('cuts the caret at the edge of a shortened line', function (): void {
    $expression = str_repeat('x', 200);

    $caret = explode("\n", SourceLocation::of($expression, new Span(0, 200))->describe('Too long'))[3];

    expect($caret)->toBe('    ' . str_repeat('^', 72));
});
