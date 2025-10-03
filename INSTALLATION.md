# Installation & Setup

## Quick Installation

```bash
composer require hagios2/laravel-shard-router
```

## Step-by-Step Setup

### 1. Install Package

```bash
composer require hagios2/laravel-shard-router
```

### 2. Publish Configuration

```bash
php artisan vendor:publish --provider="Hagios\LaravelShardRouter\ShardRouterServiceProvider" --tag="shard-router-config"
```

This creates `config/shard-router.php`

### 3. Publish Migrations

```bash
php artisan vendor:publish --provider="Hagios\LaravelShardRouter\ShardRouterServiceProvider" --tag="shard-router-migrations"
```

### 4. Configure Environment

Add to your `.env`:

```env
# Central lookup database connection
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=app_central
DB_USERNAME=root
DB_PASSWORD=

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

# Sharding Strategy
SHARD_ROUTER_STRATEGY=lookup
SHARD_LOOKUP_CACHE_ENABLED=true
SHARD_LOOKUP_CACHE_TTL=3600
```

### 5. Run Migrations

```bash
# Migrate central database (lookup table)
php artisan migrate

# Migrate all shards
php artisan shard:migrate --all
```

### 6. Add to Models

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
}
```

### 7. Create Shard Mappings

```php
use Hagios\LaravelShardRouter\Models\ShardLookup;

// Map user to shard
ShardLookup::createOrUpdateLookup('App\\Models\\User', $userId, $shardId);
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

### Test Basic Query

```php
use Hagios\LaravelShardRouter\Facades\ShardRouter;

// Get available shards
$shards = ShardRouter::getAvailableShards();
dd($shards); // Should show ['1', '2']
```

## Configuration Options

### Sharding Strategies

**Lookup Table (Default)**
```php
'strategy' => 'lookup',
```

**Hash-based**
```php
'strategy' => 'hash',
'hash' => [
    'function' => 'crc32',
    'num_shards' => 4,
],
```

### Caching

```env
SHARD_LOOKUP_CACHE_ENABLED=true
SHARD_LOOKUP_CACHE_TTL=3600
SHARD_LOOKUP_CACHE_DRIVER=redis  # or null for default
```

### Scatter-Gather

```env
SHARD_SCATTER_GATHER_ENABLED=true
SHARD_SCATTER_MAX_CONCURRENT=5
SHARD_SCATTER_TIMEOUT=5000
SHARD_SCATTER_FAILURE_STRATEGY=partial  # or all_or_nothing
```

## Troubleshooting

### Package Not Found

Make sure you've run:
```bash
composer require hagios2/laravel-shard-router
composer dump-autoload
```

### Provider Not Registered

The package uses auto-discovery. If it's not working, manually add to `config/app.php`:
```php
'providers' => [
    // ...
    Hagios\LaravelShardRouter\ShardRouterServiceProvider::class,
],

'aliases' => [
    // ...
    'ShardRouter' => Hagios\LaravelShardRouter\Facades\ShardRouter::class,
],
```

### Database Connection Issues

1. Verify database credentials in `.env`
2. Ensure databases exist:
   ```sql
   CREATE DATABASE app_central;
   CREATE DATABASE app_shard_1;
   CREATE DATABASE app_shard_2;
   ```
3. Test connection:
   ```bash
   php artisan shard:health
   ```

### Migration Errors

If migrations fail:
```bash
# Clear cache
php artisan config:clear
php artisan cache:clear

# Re-run migrations
php artisan migrate:fresh
php artisan shard:migrate --all
```

## Next Steps

- Read the [Quick Start Guide](QUICKSTART.md)
- Check [Examples](EXAMPLES.md) for real-world use cases
- Review [Configuration](config/shard-router.php) options
- See [README](README.md) for complete documentation
