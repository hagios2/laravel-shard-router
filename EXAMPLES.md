# Laravel Shard Router - Examples

This document provides practical examples for common use cases.

## Basic Setup Example

### 1. Configure Shards in .env

```env
# Shard 1
SHARD_1_DB_HOST=192.168.1.10
SHARD_1_DB_DATABASE=app_shard_1
SHARD_1_DB_USERNAME=root
SHARD_1_DB_PASSWORD=secret

# Shard 2
SHARD_2_DB_HOST=192.168.1.11
SHARD_2_DB_DATABASE=app_shard_2
SHARD_2_DB_USERNAME=root
SHARD_2_DB_PASSWORD=secret
```

### 2. Configure Strategy

```env
SHARD_ROUTER_STRATEGY=lookup
SHARD_LOOKUP_CACHE_ENABLED=true
SHARD_LOOKUP_CACHE_TTL=3600
```

## Use Case 1: Multi-Tenant SaaS Application

### Scenario
You have multiple tenants and want to shard by tenant ID for data isolation.

### Model Setup

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Hagios\LaravelShardRouter\Traits\Shardable;
use Hagios\LaravelShardRouter\Contracts\ShardableInterface;

class Tenant extends Model implements ShardableInterface
{
    use Shardable;

    protected $shardKey = 'id';
    protected $shardStrategy = 'lookup';

    public function resolveShardContext(): mixed
    {
        return $this->id;
    }
}

class Project extends Model implements ShardableInterface
{
    use Shardable;

    protected $shardKey = 'tenant_id';
    protected $shardStrategy = 'lookup';

    public function resolveShardContext(): mixed
    {
        return $this->tenant_id ?? session('tenant_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
```

### Controller

```php
<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Hagios\LaravelShardRouter\Facades\ShardRouter;

class ProjectController extends Controller
{
    public function index()
    {
        $tenantId = auth()->user()->tenant_id;

        // Automatically queries the correct shard
        $projects = Project::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get();

        return view('projects.index', compact('projects'));
    }

    public function globalStats()
    {
        // Query across all shards
        $totalProjects = ShardRouter::aggregate(function ($connection) {
            return $connection->table('projects')->count();
        }, 'sum');

        $activeProjects = ShardRouter::scatterGather(function ($connection) {
            return $connection->table('projects')
                ->where('status', 'active')
                ->count();
        }, null, 'sum');

        return view('admin.stats', compact('totalProjects', 'activeProjects'));
    }
}
```

### Middleware

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Hagios\LaravelShardRouter\Models\ShardLookup;

class SetTenantShard
{
    public function handle($request, Closure $next)
    {
        $tenantId = auth()->user()?->tenant_id ?? $request->header('X-Tenant-ID');

        if ($tenantId) {
            session(['tenant_id' => $tenantId]);

            // Optionally set the shard in the request
            $shardId = ShardLookup::findShardId('App\\Models\\Tenant', $tenantId);
            $request->merge(['shard_id' => $shardId]);
        }

        return $next($request);
    }
}
```

## Use Case 2: E-commerce with User-Based Sharding

### Scenario
Shard user data and orders by user ID using hash strategy for even distribution.

### Configuration

```php
// config/shard-router.php
'strategy' => 'hash',
'hash' => [
    'function' => 'crc32',
    'num_shards' => 4,
],
```

### Models

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Hagios\LaravelShardRouter\Traits\Shardable;
use Hagios\LaravelShardRouter\Contracts\ShardableInterface;

class Order extends Model implements ShardableInterface
{
    use Shardable;

    protected $shardKey = 'user_id';
    protected $shardStrategy = 'hash';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}

class OrderItem extends Model implements ShardableInterface
{
    use Shardable;

    protected $shardStrategy = 'hash';

    public function resolveShardContext(): mixed
    {
        // Use the order's user_id for consistent sharding
        return $this->order->user_id ?? request()->user()->id;
    }
}
```

### Service

```php
<?php

namespace App\Services;

use App\Models\Order;
use Hagios\LaravelShardRouter\Facades\ShardRouter;

class OrderService
{
    public function getUserOrders(int $userId)
    {
        // Automatically routed to correct shard
        return Order::where('user_id', $userId)
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getRecentOrders(int $limit = 100)
    {
        // Query all shards and merge results
        return ShardRouter::scatterGather(function ($connection) use ($limit) {
            return $connection->table('orders')
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();
        }, null, 'merge')
            ->sortByDesc('created_at')
            ->take($limit);
    }

    public function getTotalRevenue()
    {
        return ShardRouter::aggregate(function ($connection) {
            return $connection->table('orders')
                ->where('status', 'completed')
                ->sum('total_amount');
        }, 'sum');
    }
}
```

## Use Case 3: Analytics Queries Across Shards

### Service

```php
<?php

namespace App\Services;

use Hagios\LaravelShardRouter\Facades\ShardRouter;
use Carbon\Carbon;

class AnalyticsService
{
    public function getUserGrowth(Carbon $startDate, Carbon $endDate)
    {
        return ShardRouter::scatterGather(function ($connection, $shardId) use ($startDate, $endDate) {
            return $connection->table('users')
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->groupBy('date')
                ->get()
                ->mapWithKeys(fn($row) => [$row->date => $row->count]);
        })
        ->reduce(function ($carry, $shardData) {
            foreach ($shardData as $date => $count) {
                $carry[$date] = ($carry[$date] ?? 0) + $count;
            }
            return $carry;
        }, []);
    }

    public function getTopUsers(int $limit = 10)
    {
        $results = ShardRouter::scatterGather(function ($connection) use ($limit) {
            return $connection->table('orders')
                ->selectRaw('user_id, SUM(total_amount) as total_spent, COUNT(*) as order_count')
                ->where('status', 'completed')
                ->groupBy('user_id')
                ->orderByDesc('total_spent')
                ->limit($limit)
                ->get();
        });

        return $results->flatten(1)
            ->sortByDesc('total_spent')
            ->take($limit)
            ->values();
    }
}
```

## Use Case 4: Data Migration Between Shards

### Command

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Hagios\LaravelShardRouter\Models\ShardLookup;
use Hagios\LaravelShardRouter\Facades\ShardRouter;

class MigrateUserToShard extends Command
{
    protected $signature = 'shard:migrate-user {user_id} {target_shard}';
    protected $description = 'Migrate a user to a different shard';

    public function handle()
    {
        $userId = $this->argument('user_id');
        $targetShard = $this->argument('target_shard');

        // Find current shard
        $currentShardId = ShardLookup::findShardId('App\\Models\\User', $userId);

        if (!$currentShardId) {
            $this->error("User {$userId} not found in lookup table");
            return 1;
        }

        if ($currentShardId == $targetShard) {
            $this->error("User is already on shard {$targetShard}");
            return 1;
        }

        $this->info("Migrating user {$userId} from shard {$currentShardId} to {$targetShard}");

        // Fetch user data from current shard
        $userData = ShardRouter::onShard($currentShardId, function ($connection) use ($userId) {
            return $connection->table('users')->where('id', $userId)->first();
        });

        if (!$userData) {
            $this->error("User {$userId} not found on shard {$currentShardId}");
            return 1;
        }

        // Begin migration
        ShardRouter::onShard($targetShard, function ($connection) use ($userData) {
            $connection->table('users')->insert((array) $userData);
        });

        // Update lookup table
        ShardLookup::createOrUpdateLookup('App\\Models\\User', $userId, $targetShard);

        // Delete from old shard (optional, can keep for backup)
        if ($this->confirm('Delete user from old shard?')) {
            ShardRouter::onShard($currentShardId, function ($connection) use ($userId) {
                $connection->table('users')->where('id', $userId)->delete();
            });
        }

        $this->info("Migration completed successfully!");

        return 0;
    }
}
```

## Use Case 5: Custom Context Resolver for API Tokens

### Context Resolver

```php
<?php

namespace App\Sharding;

use Hagios\LaravelShardRouter\Contracts\ContextResolverInterface;
use Illuminate\Support\Facades\Cache;

class ApiTokenContextResolver implements ContextResolverInterface
{
    public function resolveContext(): mixed
    {
        $token = request()->bearerToken();

        if (!$token) {
            return null;
        }

        // Cache token-to-user mapping
        return Cache::remember("token:{$token}:user_id", 3600, function () use ($token) {
            // Lookup user ID from token
            $tokenData = \DB::table('personal_access_tokens')
                ->where('token', hash('sha256', $token))
                ->first();

            return $tokenData?->tokenable_id;
        });
    }

    public function canResolve(): bool
    {
        return request()->bearerToken() !== null;
    }

    public function priority(): int
    {
        return 150; // Higher than auth resolver
    }
}
```

### Register in Config

```php
// config/shard-router.php
'context_resolvers' => [
    \App\Sharding\ApiTokenContextResolver::class,
    \Hagios\LaravelShardRouter\Resolvers\AuthContextResolver::class,
    \Hagios\LaravelShardRouter\Resolvers\RequestContextResolver::class,
],
```

## Use Case 6: Testing with Shards

### Feature Test

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Order;
use Hagios\LaravelShardRouter\Facades\ShardRouter;
use Hagios\LaravelShardRouter\Models\ShardLookup;

class OrderTest extends TestCase
{
    /** @test */
    public function user_can_create_order_on_correct_shard()
    {
        // Arrange
        $user = User::factory()->create();
        $shardId = 1;

        ShardLookup::createOrUpdateLookup('App\\Models\\User', $user->id, $shardId);

        // Act
        $this->actingAs($user)
            ->post('/orders', [
                'items' => [['product_id' => 1, 'quantity' => 2]],
            ]);

        // Assert
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
        ], "shard_{$shardId}");
    }

    /** @test */
    public function can_query_orders_across_all_shards()
    {
        // Arrange
        User::factory()->count(10)->create()->each(function ($user, $index) {
            $shardId = ($index % 2) + 1;
            ShardLookup::createOrUpdateLookup('App\\Models\\User', $user->id, $shardId);

            ShardRouter::onShard($shardId, function ($connection) use ($user) {
                $connection->table('orders')->insert([
                    'user_id' => $user->id,
                    'status' => 'completed',
                    'total_amount' => 100,
                    'created_at' => now(),
                ]);
            });
        });

        // Act
        $totalOrders = ShardRouter::aggregate(function ($connection) {
            return $connection->table('orders')->count();
        }, 'sum');

        // Assert
        $this->assertEquals(10, $totalOrders);
    }
}
```

## Performance Tips

### 1. Cache Shard Lookups

```php
// Use Redis for production
SHARD_LOOKUP_CACHE_DRIVER=redis
SHARD_LOOKUP_CACHE_TTL=3600
```

### 2. Optimize Scatter-Gather Queries

```php
// Only query specific shards when possible
$activeUserShards = [1, 3, 5];

$results = ShardRouter::scatterGather(
    fn($connection) => $connection->table('users')->where('active', true)->get(),
    $activeUserShards  // Only query these shards
);
```

### 3. Use Indexes on Shard Keys

```php
// In your migrations
Schema::table('orders', function (Blueprint $table) {
    $table->index('user_id'); // Shard key should always be indexed
});
```

### 4. Batch Operations

```php
// Instead of querying each user individually
foreach ($userIds as $userId) {
    $user = User::find($userId); // Multiple queries
}

// Use scatter-gather with whereIn
$users = ShardRouter::scatterGather(function ($connection) use ($userIds) {
    return $connection->table('users')->whereIn('id', $userIds)->get();
});
```
