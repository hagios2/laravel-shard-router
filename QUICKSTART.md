# Quick Start Guide

Get up and running with Laravel Shard Router in 5 minutes!

## Installation

```bash
composer require hagios2/laravel-shard-router
```

## Basic Setup

### 1. Publish Config

```bash
php artisan vendor:publish --provider="Hagios\LaravelShardRouter\ShardRouterServiceProvider" --tag="shard-router-config"
```

### 2. Configure Database Shards

Add to your `.env`:

```env
# Central lookup database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=app_central

# Shard 1
SHARD_1_DB_HOST=127.0.0.1
SHARD_1_DB_DATABASE=app_shard_1
SHARD_1_DB_USERNAME=root
SHARD_1_DB_PASSWORD=

# Shard 2
SHARD_2_DB_HOST=127.0.0.1
SHARD_2_DB_DATABASE=app_shard_2
SHARD_2_DB_USERNAME=root
SHARD_2_DB_PASSWORD=
```

### 3. Run Migrations

```bash
# Migrate central database (for lookup table)
php artisan migrate

# Migrate all shards
php artisan shard:migrate --all
```

### 4. Add Trait to Models

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Hagios\LaravelShardRouter\Traits\Shardable;
use Hagios\LaravelShardRouter\Contracts\ShardableInterface;

class Order extends Model implements ShardableInterface
{
    use Shardable;

    protected $shardKey = 'user_id'; // Field used for sharding
}
```

### 5. Create Shard Mappings

```php
use Hagios\LaravelShardRouter\Models\ShardLookup;

// Map user to shard 1
ShardLookup::createOrUpdateLookup('App\\Models\\User', $userId, 1);
```

## Usage Examples

### Query a Specific User's Data

```php
// Automatically routes to correct shard
$orders = Order::where('user_id', $userId)->get();
```

### Query Across All Shards

```php
use Hagios\LaravelShardRouter\Facades\ShardRouter;

// Get all active orders from all shards
$allOrders = ShardRouter::scatterGather(function ($connection) {
    return $connection->table('orders')
        ->where('status', 'active')
        ->get();
});
```

### Get Aggregate Data

```php
// Count total orders across all shards
$totalOrders = ShardRouter::aggregate(function ($connection) {
    return $connection->table('orders')->count();
}, 'sum');
```

### Execute on Specific Shard

```php
ShardRouter::onShard(1, function ($connection) {
    return $connection->table('orders')->where('status', 'pending')->get();
});
```

## Common Patterns

### Pattern 1: Multi-Tenant Application

```php
// Middleware to set tenant context
class SetTenantContext
{
    public function handle($request, Closure $next)
    {
        $tenantId = auth()->user()->tenant_id;
        session(['tenant_id' => $tenantId]);
        return $next($request);
    }
}

// Model
class Project extends Model implements ShardableInterface
{
    use Shardable;

    protected $shardKey = 'tenant_id';

    public function resolveShardContext(): mixed
    {
        return $this->tenant_id ?? session('tenant_id');
    }
}
```

### Pattern 2: Hash-Based Sharding

Update `config/shard-router.php`:

```php
'strategy' => 'hash',
'hash' => [
    'function' => 'crc32',
    'num_shards' => 4,
],
```

No need to manage lookup table - sharding is automatic!

### Pattern 3: Analytics Across Shards

```php
class AnalyticsService
{
    public function getTotalRevenue()
    {
        return ShardRouter::aggregate(function ($connection) {
            return $connection->table('orders')
                ->where('status', 'completed')
                ->sum('total_amount');
        }, 'sum');
    }

    public function getActiveUsers()
    {
        return ShardRouter::scatterGather(function ($connection) {
            return $connection->table('users')
                ->where('last_active_at', '>', now()->subDays(30))
                ->pluck('id');
        }, null, 'merge')->unique();
    }
}
```

## Verification

### Check Shard Health

```bash
php artisan shard:health
```

Expected output:
```
+----------+--------+-------------+---------------+
| Shard ID | Status | Connection  | Response Time |
+----------+--------+-------------+---------------+
| 1        | OK     | shard_1     | 12.34ms       |
| 2        | OK     | shard_2     | 15.67ms       |
+----------+--------+-------------+---------------+
```

### Analyze Data Distribution

```bash
php artisan shard:analyze
```

## Troubleshooting

### "Shard not found" Error

Make sure shards are configured in `config/shard-router.php`:

```php
'shards' => [
    '1' => [/* database config */],
    '2' => [/* database config */],
],
```

### "Cannot resolve shard context" Error

Ensure you have:
1. Created lookup entries for your users/tenants
2. Or configured hash strategy
3. Or provided explicit shard context

### Connection Refused

Verify database credentials in `.env` and check that databases exist:

```sql
CREATE DATABASE app_shard_1;
CREATE DATABASE app_shard_2;
```

## Next Steps

- Read the [full documentation](README.md)
- Check out [examples](EXAMPLES.md)
- Review [configuration options](config/shard-router.php)
- Set up monitoring and caching for production

## Production Checklist

- [ ] Enable Redis caching for lookups
- [ ] Configure connection pooling
- [ ] Set up monitoring for shard health
- [ ] Configure backup strategy for all shards
- [ ] Test failover scenarios
- [ ] Document your sharding strategy
- [ ] Set up alerts for unbalanced shards

## Getting Help

- Check the [README](README.md)
- Review [examples](EXAMPLES.md)
- Open an issue on GitHub
- Read [contributing guidelines](CONTRIBUTING.md)

Happy sharding! 🚀
