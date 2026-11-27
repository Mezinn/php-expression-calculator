<?php

declare(strict_types=1);

namespace Mezinn\ExpressionCalculator\Cache;

use Mezinn\ExpressionCalculator\Syntax\Ast\Node;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;

/**
 * Keeps parsed trees in any PSR-16 cache, such as APCu or Redis, so that they outlive the
 * request. Needs psr/simple-cache.
 *
 * Entries are JSON written by TreeCodec. An entry that cannot be read back, from another
 * version of this package for instance, counts as a miss and is replaced on the next compile.
 */
final readonly class Psr16Cache implements ExpressionCache
{
    private TreeCodec $codec;

    public function __construct(
        private CacheInterface $cache,
        private ?int $ttl = null,
        private string $prefix = 'expression_calculator.',
    ) {
        $this->codec = new TreeCodec();
    }

    /**
     * @throws InvalidArgumentException if the cache refuses the key
     */
    public function get(string $expression): ?Node
    {
        $entry = $this->cache->get($this->key($expression));

        if (! is_string($entry)) {
            return null;
        }

        try {
            return $this->codec->decode($expression, $entry);
        } catch (InvalidCacheEntry) {
            return null;
        }
    }

    /**
     * @throws InvalidArgumentException if the cache refuses the key
     */
    public function set(string $expression, Node $tree): void
    {
        $this->cache->set($this->key($expression), $this->codec->encode($expression, $tree), $this->ttl);
    }

    /**
     * Keys use only characters every PSR-16 implementation must accept.
     */
    private function key(string $expression): string
    {
        return sprintf('%sv%d.%s', $this->prefix, TreeCodec::VERSION, hash('xxh128', $expression));
    }
}
