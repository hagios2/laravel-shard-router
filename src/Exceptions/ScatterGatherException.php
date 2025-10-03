<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Exceptions;

use Exception;

class ScatterGatherException extends Exception
{
    public static function executionFailed(array $failedShards): self
    {
        $shardList = implode(', ', $failedShards);
        return new self("Scatter-gather execution failed on shards: {$shardList}");
    }

    public static function timeout(string|int $shardId, int $timeout): self
    {
        return new self("Query timeout on shard '{$shardId}' after {$timeout}ms");
    }

    public static function invalidMergeStrategy(string $strategy): self
    {
        return new self("Invalid merge strategy: '{$strategy}'");
    }
}
