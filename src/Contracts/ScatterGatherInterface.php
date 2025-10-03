<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Contracts;

use Closure;
use Illuminate\Support\Collection;

interface ScatterGatherInterface
{
    /**
     * Execute a query across multiple shards and merge the results.
     *
     * @param  Closure  $query  The query to execute on each shard
     * @param  array<int|string>|null  $shardIds  Specific shards to query (null = all shards)
     * @param  string  $mergeStrategy  The strategy for merging results (merge, union, sum, etc.)
     * @return Collection
     */
    public function execute(Closure $query, ?array $shardIds = null, string $mergeStrategy = 'merge'): Collection;

    /**
     * Execute a query across all shards in parallel.
     *
     * @param  Closure  $query
     * @param  string  $mergeStrategy
     * @return Collection
     */
    public function executeParallel(Closure $query, string $mergeStrategy = 'merge'): Collection;

    /**
     * Merge results from multiple shards based on the strategy.
     *
     * @param  array<Collection>  $results  Array of collections from each shard
     * @param  string  $strategy  Merge strategy (merge, union, sum, avg, min, max)
     * @return Collection
     */
    public function mergeResults(array $results, string $strategy = 'merge'): Collection;

    /**
     * Execute an aggregate query across shards.
     *
     * @param  Closure  $query
     * @param  string  $aggregate  Aggregate function (count, sum, avg, min, max)
     * @return mixed
     */
    public function aggregate(Closure $query, string $aggregate = 'count'): mixed;
}
