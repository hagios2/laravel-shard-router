<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Resolvers;

use Illuminate\Http\Request;
use Hagios\LaravelShardRouter\Contracts\ContextResolverInterface;

class RequestContextResolver implements ContextResolverInterface
{
    public function __construct(
        protected Request $request
    ) {}

    /**
     * Resolve the shard context from the request.
     */
    public function resolveContext(): mixed
    {
        // Check for shard_key in request parameters
        if ($this->request->has('shard_key')) {
            return $this->request->input('shard_key');
        }

        // Check for shard_key in headers
        if ($this->request->hasHeader('X-Shard-Key')) {
            return $this->request->header('X-Shard-Key');
        }

        // Check route parameters
        if ($this->request->route('shard_key')) {
            return $this->request->route('shard_key');
        }

        // Check for user_id in request (common pattern)
        if ($this->request->has('user_id')) {
            return $this->request->input('user_id');
        }

        return null;
    }

    /**
     * Check if this resolver can provide a valid context.
     */
    public function canResolve(): bool
    {
        return $this->resolveContext() !== null;
    }

    /**
     * Get the priority of this resolver.
     */
    public function priority(): int
    {
        return 50;
    }
}
