<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Resolvers;

use Illuminate\Support\Facades\Auth;
use Hagios\LaravelShardRouter\Contracts\ContextResolverInterface;

class AuthContextResolver implements ContextResolverInterface
{
    /**
     * Resolve the shard context from the authenticated user.
     */
    public function resolveContext(): mixed
    {
        $user = Auth::user();

        if (!$user) {
            return null;
        }

        $keyName = config('shard-router.default_field', 'id');

        return $user->getAttribute($keyName);
    }

    /**
     * Check if this resolver can provide a valid context.
     */
    public function canResolve(): bool
    {
        return Auth::check();
    }

    /**
     * Get the priority of this resolver.
     */
    public function priority(): int
    {
        return 100;
    }
}
