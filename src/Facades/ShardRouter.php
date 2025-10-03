<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string|int|null resolveShardId(mixed $context)
 * @method static \Illuminate\Database\Connection connection(string|int $shardId)
 * @method static mixed onShard(string|int $shardId, \Closure $callback)
 * @method static \Illuminate\Support\Collection scatterGather(\Closure $callback, ?array $shardIds = null, string $mergeStrategy = 'merge')
 * @method static mixed aggregate(\Closure $callback, string $aggregate = 'count')
 * @method static array getAvailableShards()
 * @method static bool shardExists(string|int $shardId)
 * @method static \Illuminate\Support\Collection queryAllShards(string $table)
 * @method static \Hagios\LaravelShardRouter\Contracts\ShardResolverInterface getResolver()
 * @method static \Hagios\LaravelShardRouter\Contracts\ScatterGatherInterface getScatterGather()
 *
 * @see \Hagios\LaravelShardRouter\ShardRouter
 */
class ShardRouter extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'shard-router';
    }
}
