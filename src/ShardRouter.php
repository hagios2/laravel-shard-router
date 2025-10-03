<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Database\DatabaseManager;
use Hagios\LaravelShardRouter\Contracts\ShardResolverInterface;
use Hagios\LaravelShardRouter\Contracts\ScatterGatherInterface;

class ShardRouter
{
    public function __construct(
        protected ShardResolverInterface $resolver,
        protected ScatterGatherInterface $scatterGather,
        protected DatabaseManager $db
    ) {}

    /**
     * Resolve the shard ID for the given context.
     */
    public function resolveShardId(mixed $context): string|int|null
    {
        return $this->resolver->resolve($context);
    }

    /**
     * Get a database connection for a specific shard.
     */
    public function connection(string|int $shardId): \Illuminate\Database\Connection
    {
        $connectionName = "shard_{$shardId}";

        return $this->db->connection($connectionName);
    }

    /**
     * Execute a query on a specific shard.
     */
    public function onShard(string|int $shardId, Closure $callback): mixed
    {
        $connection = $this->connection($shardId);

        return $callback($connection, $shardId);
    }

    /**
     * Execute a query across all shards (scatter-gather).
     */
    public function scatterGather(Closure $callback, ?array $shardIds = null, string $mergeStrategy = 'merge'): Collection
    {
        return $this->scatterGather->execute($callback, $shardIds, $mergeStrategy);
    }

    /**
     * Execute an aggregate query across all shards.
     */
    public function aggregate(Closure $callback, string $aggregate = 'count'): mixed
    {
        return $this->scatterGather->aggregate($callback, $aggregate);
    }

    /**
     * Get all available shard IDs.
     */
    public function getAvailableShards(): array
    {
        return $this->resolver->getAvailableShards();
    }

    /**
     * Check if a shard exists.
     */
    public function shardExists(string|int $shardId): bool
    {
        return $this->resolver->shardExists($shardId);
    }

    /**
     * Query a table across all shards.
     */
    public function queryAllShards(string $table): Collection
    {
        return $this->scatterGather(function ($connection) use ($table) {
            return $connection->table($table)->get();
        });
    }

    /**
     * Get the shard resolver instance.
     */
    public function getResolver(): ShardResolverInterface
    {
        return $this->resolver;
    }

    /**
     * Get the scatter-gather instance.
     */
    public function getScatterGather(): ScatterGatherInterface
    {
        return $this->scatterGather;
    }
}
