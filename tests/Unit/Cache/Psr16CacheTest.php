<?php

declare(strict_types=1);

use Mezinn\ExpressionCalculator\Cache\Psr16Cache;
use Mezinn\ExpressionCalculator\Calculator;
use Mezinn\ExpressionCalculator\Syntax\Parser;
use Mezinn\ExpressionCalculator\Tests\Support\ArrayCache;

it('stores trees under versioned, hashed keys with the given time to live', function (): void {
    $backend = new ArrayCache();
    $cache = new Psr16Cache($backend, ttl: 3600);
    $tree = Parser::parse('price * qty');

    $cache->set('price * qty', $tree);

    $key = 'expression_calculator.v1.' . hash('xxh128', 'price * qty');
    expect(array_keys($backend->values))->toBe([$key])
        ->and($backend->ttls[$key])->toBe(3600)
        ->and($backend->values[$key])->toBeString()
        ->and($cache->get('price * qty'))->toEqual($tree);
});

it('uses the prefix it is given', function (): void {
    $backend = new ArrayCache();

    (new Psr16Cache($backend, prefix: 'app.'))->set('1', Parser::parse('1'));

    expect(array_key_first($backend->values))->toStartWith('app.v1.');
});

it('misses for expressions it has not seen and for entries it cannot read', function (mixed $entry): void {
    $backend = new ArrayCache();
    $cache = new Psr16Cache($backend);
    $backend->values['expression_calculator.v1.' . hash('xxh128', 'a')] = $entry;

    expect($cache->get('a'))->toBeNull()
        ->and($cache->get('never stored'))->toBeNull();
})->with([
    'corrupt' => ['{"version":1'],
    'not a string' => [['tree' => 1]],
    'another expression' => ['{"version":1,"expression":"b","tree":["v","b",0,1]}'],
]);

it('serves a calculator across instances, as across requests', function (): void {
    $backend = new ArrayCache();

    (new Calculator(cache: new Psr16Cache($backend)))->compile('round(price * qty, 2)');
    $compiled = (new Calculator(cache: new Psr16Cache($backend)))->compile('round(price * qty, 2)');

    expect($backend->values)->toHaveCount(1)
        ->and($compiled->evaluate(['price' => '1.005', 'qty' => 1])->toString())->toBe('1.01');
});
