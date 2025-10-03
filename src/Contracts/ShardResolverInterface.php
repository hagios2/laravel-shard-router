<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Contracts;

interface ShardResolverInterface
{
    /**
     * Resolve the shard ID for the given context.
     *
     * @param  mixed  $context  The context to resolve (e.g., user ID, model instance, array)
     * @return string|int|null The shard ID, or null if cannot be resolved
     */
    public function resolve(mixed $context): string|int|null;

    /**
     * Resolve shard ID from a model instance.
     *
     * @param  object  $model  The model instance
     * @return string|int|null
     */
    public function resolveFromModel(object $model): string|int|null;

    /**
     * Resolve shard ID from a specific key value.
     *
     * @param  mixed  $key  The shard key value
     * @return string|int|null
     */
    public function resolveFromKey(mixed $key): string|int|null;

    /**
     * Get all available shard IDs.
     *
     * @return array<int|string>
     */
    public function getAvailableShards(): array;

    /**
     * Check if a shard ID exists and is available.
     *
     * @param  string|int  $shardId
     * @return bool
     */
    public function shardExists(string|int $shardId): bool;
}
