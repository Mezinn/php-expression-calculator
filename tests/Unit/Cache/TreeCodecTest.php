<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Cache\InvalidCacheEntry;
use Mezinn\ExpressionCalculator\Cache\TreeCodec;
use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Tests\Support\RandomTree;

it('reads back the tree it wrote, spans included', function (string $expression): void {
    $codec = new TreeCodec();
    $tree = Parser::parse($expression);

    expect($codec->decode($expression, $codec->encode($expression, $tree)))->toEqual($tree);
})->with([
    '(price * qty) * (1 + vat) - discount',
    'total > 100 and not vip ? round(total * 0.9, 2) : total',
    'max(a, -b, f(), true, false, 007.50)',
    "price\n  * qty",
]);

it('reads back random trees', function (int $seed): void {
    $codec = new TreeCodec();
    $tree = (new RandomTree($seed))->node();

    expect($codec->decode('x', $codec->encode('x', $tree)))->toEqual($tree);
})->with(range(1, 100));

it('handles trees deeper than the default JSON depth', function (): void {
    $codec = new TreeCodec();
    $expression = implode(' + ', range(1, 2000));
    $tree = Parser::parse($expression);

    expect($codec->decode($expression, $codec->encode($expression, $tree)))->toEqual($tree);
});

it('writes compact JSON', function (): void {
    expect((new TreeCodec())->encode('-a * 2', Parser::parse('-a * 2')))
        ->toBe('{"version":1,"expression":"-a * 2","tree":["o","Multiply",["u","Negate",["v","a",1,2],0,2],["n","2",5,6],0,6]}');
});

it('refuses entries it cannot trust', function (string $entry, string $reason): void {
    expect(fn(): mixed => (new TreeCodec())->decode('a', $entry))
        ->toThrow(InvalidCacheEntry::class, "The cache entry is invalid: {$reason}.");
})->with([
    ['not json', 'not JSON'],
    ['"a"', 'written by another version'],
    ['{"version":2,"expression":"a","tree":["v","a",0,1]}', 'written by another version'],
    ['{"version":1,"expression":"b","tree":["v","b",0,1]}', 'it belongs to another expression'],
    ['{"version":1,"expression":"a"}', 'a node is not a list'],
    ['{"version":1,"expression":"a","tree":{"kind":"v"}}', 'a node is not a list'],
    ['{"version":1,"expression":"a","tree":["x","a",0,1]}', 'unknown kind of node'],
    ['{"version":1,"expression":"a","tree":["v",1,0,1]}', 'a string is missing'],
    ['{"version":1,"expression":"a","tree":["b","true",0,1]}', 'a boolean is missing'],
    ['{"version":1,"expression":"a","tree":["n","1e3",0,1]}', 'a number is malformed'],
    ['{"version":1,"expression":"a","tree":["v","a",1,0]}', 'a span is malformed'],
    ['{"version":1,"expression":"a","tree":["v","a",-1,1]}', 'a span is malformed'],
    ['{"version":1,"expression":"a","tree":["v","a",0]}', 'a span is malformed'],
    ['{"version":1,"expression":"a","tree":["u","Square",["v","a",0,1],0,1]}', 'unknown operator'],
    ['{"version":1,"expression":"a","tree":["o","Xor",["v","a",0,1],["v","a",0,1],0,1]}', 'unknown operator'],
    ['{"version":1,"expression":"a","tree":["f","max",{"first":1},0,1]}', 'arguments are not a list'],
    ['{"version":1,"expression":"a","tree":["c",["v","a",0,1],["v","a",0,1],0,1]}', 'a node is not a list'],
]);
