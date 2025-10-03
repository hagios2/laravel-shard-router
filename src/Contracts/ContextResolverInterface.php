<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Contracts;

interface ContextResolverInterface
{
    /**
     * Resolve the shard context from the current request/environment.
     *
     * @return mixed The context that can be used for shard resolution (e.g., user ID, tenant ID)
     */
    public function resolveContext(): mixed;

    /**
     * Check if this resolver can provide a valid context.
     *
     * @return bool
     */
    public function canResolve(): bool;

    /**
     * Get the priority of this resolver (higher = checked first).
     *
     * @return int
     */
    public function priority(): int;
}
