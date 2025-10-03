<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Resolvers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use Hagios\LaravelShardRouter\Contracts\ShardResolverInterface;
use Hagios\LaravelShardRouter\Contracts\ShardableInterface;
use Hagios\LaravelShardRouter\Exceptions\ShardResolutionException;

class DefaultResolver implements ShardResolverInterface
{
    /**
     * Resolve the shard ID for the given context.
     */
    public function resolve(mixed $context): string|int|null
    {
        if ($context === null) {
            return null;
        }

        // If context is a model instance
        if ($context instanceof Model) {
            return $this->resolveFromModel($context);
        }

        // If context is a scalar value (ID)
        if (is_scalar($context)) {
            return $this->resolveFromKey($context);
        }

        // If context is an array with a key
        if (is_array($context) && isset($context['shard_key'])) {
            return $this->resolveFromKey($context['shard_key']);
        }

        return null;
    }

    /**
     * Resolve shard ID from a model instance.
     */
    public function resolveFromModel(object $model): string|int|null
    {
        if ($model instanceof ShardableInterface) {
            $shardKey = $model->getShardKey();
            $strategy = $model->getShardStrategy();

            return $this->resolveByStrategy($shardKey, $strategy);
        }

        if ($model instanceof Model) {
            $keyName = config('shard-router.default_field', 'id');
            $shardKey = $model->getAttribute($keyName);

            return $this->resolveFromKey($shardKey);
        }

        return null;
    }

    /**
     * Resolve shard ID from a specific key value.
     */
    public function resolveFromKey(mixed $key): string|int|null
    {
        if ($key === null) {
            return null;
        }

        $strategy = config('shard-router.strategy', 'lookup');

        return $this->resolveByStrategy($key, $strategy);
    }

    /**
     * Resolve shard using the specified strategy.
     */
    protected function resolveByStrategy(mixed $key, string $strategy): string|int|null
    {
        return match ($strategy) {
            'lookup' => $this->resolveLookup($key),
            'hash' => $this->resolveHash($key),
            default => null,
        };
    }

    /**
     * Resolve shard using lookup table strategy.
     */
    protected function resolveLookup(mixed $key): string|int|null
    {
        $cacheEnabled = config('shard-router.lookup.cache_enabled', true);
        $cacheKey = "shard_lookup:{$key}";

        if ($cacheEnabled) {
            $cached = $this->getCacheDriver()->get($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        $lookupModel = config('shard-router.lookup.model');
        $lookup = $lookupModel::where('model_id', $key)->first();

        if (!$lookup) {
            return null;
        }

        $shardId = $lookup->shard_id;

        if ($cacheEnabled) {
            $ttl = config('shard-router.lookup.cache_ttl', 3600);
            $this->getCacheDriver()->put($cacheKey, $shardId, $ttl);
        }

        return $shardId;
    }

    /**
     * Resolve shard using hash strategy.
     */
    protected function resolveHash(mixed $key): string|int|null
    {
        $hashFunction = config('shard-router.hash.function', 'crc32');
        $numShards = config('shard-router.hash.num_shards', 4);

        $hash = match ($hashFunction) {
            'crc32' => crc32((string) $key),
            'md5' => hexdec(substr(md5((string) $key), 0, 8)),
            'sha1' => hexdec(substr(sha1((string) $key), 0, 8)),
            default => crc32((string) $key),
        };

        $shardId = abs($hash) % $numShards;

        // Shard IDs are 1-indexed by default
        return $shardId + 1;
    }

    /**
     * Get all available shard IDs.
     */
    public function getAvailableShards(): array
    {
        $shards = config('shard-router.shards', []);
        return array_keys($shards);
    }

    /**
     * Check if a shard ID exists and is available.
     */
    public function shardExists(string|int $shardId): bool
    {
        return in_array($shardId, $this->getAvailableShards(), true);
    }

    /**
     * Get the cache driver instance.
     */
    protected function getCacheDriver(): \Illuminate\Contracts\Cache\Repository
    {
        $driver = config('shard-router.lookup.cache_driver');

        return $driver ? Cache::driver($driver) : Cache::store();
    }
}
