<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Exceptions;

use Exception;

class ShardResolutionException extends Exception
{
    public static function cannotResolve(mixed $context): self
    {
        return new self("Cannot resolve shard for context: " . json_encode($context));
    }

    public static function shardNotFound(string|int $shardId): self
    {
        return new self("Shard '{$shardId}' not found in configuration");
    }

    public static function noShardContext(): self
    {
        return new self("No shard context available. Cannot determine which shard to use.");
    }
}
