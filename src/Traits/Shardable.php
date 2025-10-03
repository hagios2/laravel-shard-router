<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Traits;

use Hagios\LaravelShardRouter\Contracts\ShardableInterface;
use Hagios\LaravelShardRouter\Facades\ShardRouter;

trait Shardable
{
    /**
     * The shard ID for this model instance.
     */
    protected string|int|null $shardId = null;

    /**
     * Boot the Shardable trait.
     */
    public static function bootShardable(): void
    {
        static::creating(function ($model) {
            if ($model instanceof ShardableInterface && !$model->getConnectionName()) {
                $shardId = ShardRouter::resolveShardId($model->getShardContext());

                if ($shardId !== null) {
                    $model->setConnection("shard_{$shardId}");
                }
            }
        });

        static::retrieved(function ($model) {
            if ($model instanceof ShardableInterface) {
                $shardId = ShardRouter::resolveShardId($model->getShardContext());

                if ($shardId !== null) {
                    $model->shardId = $shardId;
                }
            }
        });
    }

    /**
     * Get the shard key field name for this model.
     */
    public function getShardKeyName(): string
    {
        return $this->shardKey ?? config('shard-router.default_field', 'id');
    }

    /**
     * Get the shard key value for this model instance.
     */
    public function getShardKey(): mixed
    {
        return $this->getAttribute($this->getShardKeyName());
    }

    /**
     * Get the shard context for this model.
     */
    public function getShardContext(): mixed
    {
        // If shard context is defined on the model, use it
        if (method_exists($this, 'resolveShardContext')) {
            return $this->resolveShardContext();
        }

        // Otherwise use the shard key
        return $this->getShardKey();
    }

    /**
     * Get the sharding strategy for this model.
     */
    public function getShardStrategy(): string
    {
        return $this->shardStrategy ?? config('shard-router.strategy', 'lookup');
    }

    /**
     * Set the shard connection for this model instance.
     */
    public function onShard(string|int $shardId): static
    {
        $this->shardId = $shardId;
        $this->setConnection("shard_{$shardId}");

        return $this;
    }

    /**
     * Get the current shard ID for this model instance.
     */
    public function getShardId(): string|int|null
    {
        return $this->shardId;
    }

    /**
     * Create a new Eloquent query builder for the model on all shards.
     */
    public function newQueryForAllShards(): mixed
    {
        return ShardRouter::queryAllShards($this->getTable());
    }

    /**
     * Scope a query to a specific shard.
     */
    public function scopeOnShard($query, string|int $shardId): mixed
    {
        return $query->setConnection("shard_{$shardId}");
    }

    /**
     * Scope a query to execute across all shards.
     */
    public function scopeAcrossShards($query): mixed
    {
        return ShardRouter::scatterGather(fn($connection) => $query->setConnection($connection->getName()));
    }
}
