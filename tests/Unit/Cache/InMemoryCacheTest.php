<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Cache\InMemoryCache;
use Mezinn\ExpressionCalculator\Cache\InvalidCapacity;
use Mezinn\ExpressionCalculator\Syntax\Parser;

it('returns what it was given', function (): void {
    $cache = new InMemoryCache();
    $tree = Parser::parse('a + b');

    $cache->set('a + b', $tree);

    expect($cache->get('a + b'))->toBe($tree)
        ->and($cache->get('a+b'))->toBeNull();
});

it('drops the least recently used tree when full', function (): void {
    $cache = new InMemoryCache(2);
    $cache->set('a', Parser::parse('a'));
    $cache->set('b', Parser::parse('b'));
    $cache->get('a');
    $cache->set('c', Parser::parse('c'));

    expect($cache->get('b'))->toBeNull()
        ->and($cache->get('a'))->not->toBeNull()
        ->and($cache->get('c'))->not->toBeNull()
        ->and($cache->count())->toBe(2);
});

it('replaces a tree stored again', function (): void {
    $cache = new InMemoryCache(2);
    $second = Parser::parse('x');
    $cache->set('x', Parser::parse('x'));
    $cache->set('x', $second);

    expect($cache->get('x'))->toBe($second)
        ->and($cache->count())->toBe(1);
});

it('refuses a capacity below one', function (int $capacity): void {
    expect(fn(): InMemoryCache => new InMemoryCache($capacity))
        ->toThrow(InvalidCapacity::class, "A cache must hold at least one expression, {$capacity} given.");
})->with([0, -1]);
