<?php

declare(strict_types=1);

namespace App\Core;

use Memcached;

/**
 * Cache class - Wrapper for Memcached
 *
 * Features:
 * - Singleton pattern
 * - Key prefixing
 * - TTL management
 * - Cache invalidation
 * - Stats tracking
 */
class Cache
{
    private static ?Cache $instance = null;
    private ?Memcached $memcached = null;
    private array $config;
    private bool $enabled = true;
    private int $hits = 0;
    private int $misses = 0;

    /**
     * Private constructor
     */
    private function __construct(array $config)
    {
        $this->config = $config;
        $this->connect();
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(array $config = []): Cache
    {
        if (self::$instance === null) {
            self::$instance = new self($config);
        }

        return self::$instance;
    }

    /**
     * Connect to Memcached server
     */
    private function connect(): void
    {
        if (!extension_loaded('memcached')) {
            Logger::getInstance()->warning('Memcached extension not loaded. Caching disabled.');
            $this->enabled = false;
            return;
        }

        try {
            $this->memcached = new Memcached();
            $this->memcached->addServer(
                $this->config['host'],
                $this->config['port']
            );

            // Test connection
            $stats = $this->memcached->getStats();
            if (empty($stats)) {
                throw new \RuntimeException('Memcached server not available');
            }
        } catch (\Exception $e) {
            Logger::getInstance()->warning('Memcached connection failed: ' . $e->getMessage());
            $this->enabled = false;
        }
    }

    /**
     * Generate cache key with prefix
     */
    private function getKey(string $key): string
    {
        return $this->config['prefix'] . $key;
    }

    /**
     * Get value from cache
     */
    public function get(string $key): mixed
    {
        if (!$this->enabled) {
            return null;
        }

        $value = $this->memcached->get($this->getKey($key));

        if ($this->memcached->getResultCode() === Memcached::RES_SUCCESS) {
            $this->hits++;
            Logger::getInstance()->debug("Cache HIT: {$key}");
            return $value;
        }

        $this->misses++;
        Logger::getInstance()->debug("Cache MISS: {$key}");
        return null;
    }

    /**
     * Set value in cache
     */
    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $ttl = $ttl ?: $this->config['ttl']['list'];

        $result = $this->memcached->set($this->getKey($key), $value, $ttl);

        if ($result) {
            Logger::getInstance()->debug("Cache SET: {$key} (TTL: {$ttl}s)");
        }

        return $result;
    }

    /**
     * Delete value from cache
     */
    public function delete(string $key): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $result = $this->memcached->delete($this->getKey($key));
        Logger::getInstance()->debug("Cache DELETE: {$key}");

        return $result;
    }

    /**
     * Delete multiple keys matching pattern
     */
    public function deletePattern(string $pattern): int
    {
        if (!$this->enabled) {
            return 0;
        }

        $deleted = 0;
        $prefix = $this->config['prefix'];

        // Get all keys (this is not efficient for large caches)
        $allKeys = $this->memcached->getAllKeys();

        if ($allKeys) {
            foreach ($allKeys as $key) {
                if (str_starts_with($key, $prefix . $pattern)) {
                    if ($this->memcached->delete($key)) {
                        $deleted++;
                    }
                }
            }
        }

        Logger::getInstance()->debug("Cache DELETE pattern: {$pattern} ({$deleted} keys)");

        return $deleted;
    }

    /**
     * Flush all cache
     */
    public function flush(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        Logger::getInstance()->info('Cache FLUSH: all keys');
        return $this->memcached->flush();
    }

    /**
     * Get cache statistics
     */
    public function getStats(): array
    {
        return [
            'enabled' => $this->enabled,
            'hits' => $this->hits,
            'misses' => $this->misses,
            'hit_rate' => $this->hits + $this->misses > 0
                ? round(($this->hits / ($this->hits + $this->misses)) * 100, 2)
                : 0,
        ];
    }

    /**
     * Check if cache is enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Get TTL for specific cache type
     */
    public function getTTL(string $type = 'list'): int
    {
        return $this->config['ttl'][$type] ?? $this->config['ttl']['list'];
    }

    /**
     * Prevent cloning
     */
    private function __clone(): void {}

    /**
     * Prevent unserialization
     */
    public function __wakeup(): void
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
