<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Contracts;

interface ShardableInterface
{
    /**
     * Get the shard key field name for this model.
     *
     * @return string
     */
    public function getShardKeyName(): string;

    /**
     * Get the shard key value for this model instance.
     *
     * @return mixed
     */
    public function getShardKey(): mixed;

    /**
     * Get the shard context for this model.
     *
     * @return mixed
     */
    public function getShardContext(): mixed;

    /**
     * Get the sharding strategy for this model.
     *
     * @return string
     */
    public function getShardStrategy(): string;

    /**
     * Set the shard connection for this model instance.
     *
     * @param  string|int  $shardId
     * @return self
     */
    public function onShard(string|int $shardId): self;
}
