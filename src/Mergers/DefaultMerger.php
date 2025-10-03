<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Mergers;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Hagios\LaravelShardRouter\Contracts\ScatterGatherInterface;
use Hagios\LaravelShardRouter\Contracts\ShardResolverInterface;
use Hagios\LaravelShardRouter\Exceptions\ScatterGatherException;

class DefaultMerger implements ScatterGatherInterface
{
    public function __construct(
        protected ShardResolverInterface $resolver
    ) {}

    /**
     * Execute a query across multiple shards and merge the results.
     */
    public function execute(Closure $query, ?array $shardIds = null, string $mergeStrategy = 'merge'): Collection
    {
        $shardIds = $shardIds ?? $this->resolver->getAvailableShards();
        $results = [];
        $failureStrategy = config('shard-router.scatter_gather.failure_strategy', 'partial');

        foreach ($shardIds as $shardId) {
            if (!$this->resolver->shardExists($shardId)) {
                continue;
            }

            try {
                $connectionName = "shard_{$shardId}";
                $result = $query(DB::connection($connectionName), $shardId);

                if ($result instanceof Collection) {
                    $results[] = $result;
                } elseif (is_array($result)) {
                    $results[] = collect($result);
                } else {
                    $results[] = collect([$result]);
                }
            } catch (\Throwable $e) {
                if ($failureStrategy === 'all_or_nothing') {
                    throw new ScatterGatherException(
                        "Failed to execute query on shard {$shardId}: {$e->getMessage()}",
                        previous: $e
                    );
                }

                // Log the error but continue with partial results
                logger()->error("Shard {$shardId} query failed", [
                    'error' => $e->getMessage(),
                    'shard_id' => $shardId,
                ]);
            }
        }

        return $this->mergeResults($results, $mergeStrategy);
    }

    /**
     * Execute a query across all shards in parallel.
     */
    public function executeParallel(Closure $query, string $mergeStrategy = 'merge'): Collection
    {
        // TODO: Implement parallel execution using Laravel Queue or async promises
        // For now, fallback to sequential execution
        return $this->execute($query, null, $mergeStrategy);
    }

    /**
     * Merge results from multiple shards based on the strategy.
     */
    public function mergeResults(array $results, string $strategy = 'merge'): Collection
    {
        if (empty($results)) {
            return collect();
        }

        return match ($strategy) {
            'merge' => $this->mergeCollections($results),
            'union' => $this->unionCollections($results),
            'sum' => $this->sumCollections($results),
            'avg' => $this->avgCollections($results),
            'min' => $this->minCollections($results),
            'max' => $this->maxCollections($results),
            'count' => collect(['count' => $this->countCollections($results)]),
            default => $this->mergeCollections($results),
        };
    }

    /**
     * Execute an aggregate query across shards.
     */
    public function aggregate(Closure $query, string $aggregate = 'count'): mixed
    {
        $results = $this->execute($query, null, $aggregate);

        return match ($aggregate) {
            'count', 'sum' => $results->first(),
            'avg' => $results->avg(),
            'min' => $results->min(),
            'max' => $results->max(),
            default => $results->first(),
        };
    }

    /**
     * Merge collections by combining all items.
     */
    protected function mergeCollections(array $collections): Collection
    {
        $merged = collect();

        foreach ($collections as $collection) {
            $merged = $merged->merge($collection);
        }

        return $merged;
    }

    /**
     * Union collections (merge and remove duplicates).
     */
    protected function unionCollections(array $collections): Collection
    {
        return $this->mergeCollections($collections)->unique();
    }

    /**
     * Sum all numeric values across collections.
     */
    protected function sumCollections(array $collections): Collection
    {
        $sum = 0;

        foreach ($collections as $collection) {
            $sum += $collection->sum();
        }

        return collect([$sum]);
    }

    /**
     * Calculate average across collections.
     */
    protected function avgCollections(array $collections): Collection
    {
        $merged = $this->mergeCollections($collections);
        return collect([$merged->avg()]);
    }

    /**
     * Get minimum value across collections.
     */
    protected function minCollections(array $collections): Collection
    {
        $merged = $this->mergeCollections($collections);
        return collect([$merged->min()]);
    }

    /**
     * Get maximum value across collections.
     */
    protected function maxCollections(array $collections): Collection
    {
        $merged = $this->mergeCollections($collections);
        return collect([$merged->max()]);
    }

    /**
     * Count total items across collections.
     */
    protected function countCollections(array $collections): int
    {
        $count = 0;

        foreach ($collections as $collection) {
            $count += $collection->count();
        }

        return $count;
    }
}
