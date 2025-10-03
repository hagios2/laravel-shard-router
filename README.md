# Laravel Shard Router

A flexible and configurable database sharding package for Laravel with support for multiple routing strategies.

## Features

- 🎯 **Multiple Sharding Strategies**: Lookup table, hash-based, or custom strategies
- 🔄 **Scatter-Gather Support**: Query across multiple shards with intelligent result merging
- ⚡ **Performance Optimized**: Built-in caching, lazy connections, and efficient query routing
- 🎨 **Fully Configurable**: Override any component via configuration or dependency injection
- 🔧 **Eloquent Integration**: Seamless integration with Eloquent models via traits
- 📊 **Monitoring Tools**: Built-in commands for health checks and data distribution analysis
- 🧪 **Production Ready**: Comprehensive error handling and logging

## Requirements

- PHP 8.2 or higher
- Laravel 10.x or 11.x

## Installation

Install the package via Composer:

```bash
composer require hagios2/laravel-shard-router
```

Publish the configuration file:

```bash
php artisan vendor:publish --provider="Hagios\LaravelShardRouter\ShardRouterServiceProvider" --tag="shard-router-config"
```

Publish and run the migrations:

```bash
php artisan vendor:publish --provider="Hagios\LaravelShardRouter\ShardRouterServiceProvider" --tag="shard-router-migrations"
php artisan migrate
```

## Configuration

The package uses a central configuration file `config/shard-router.php`. Here are the key configuration options:

### Basic Configuration

```php
return [
    'enabled' => true,
    'strategy' => 'lookup', // 'lookup', 'hash', 'custom'

    'default_model' => 'App\\Models\\User',
    'default_field' => 'id',
];
```

### Define Your Shards

```php
'shards' => [
    '1' => [
        'driver' => 'mysql',
        'host' => env('SHARD_1_DB_HOST', '127.0.0.1'),
        'database' => env('SHARD_1_DB_DATABASE', 'app_shard_1'),
        'username' => env('SHARD_1_DB_USERNAME', 'root'),
        'password' => env('SHARD_1_DB_PASSWORD', ''),
        // ... other connection options
    ],
    '2' => [
        // Second shard configuration
    ],
],
```

### Lookup Strategy

Uses a central lookup table to map entities to shards:

```php
'lookup' => [
    'connection' => 'mysql',
    'model' => \Hagios\LaravelShardRouter\Models\ShardLookup::class,
    'cache_enabled' => true,
    'cache_ttl' => 3600, // seconds
],
```

### Hash Strategy

Algorithmic sharding using hash functions:

```php
'hash' => [
    'function' => 'crc32', // 'crc32', 'md5', 'sha1'
    'num_shards' => 4,
],
```

### Scatter-Gather Configuration

```php
'scatter_gather' => [
    'enabled' => true,
    'max_concurrent' => 5,
    'timeout_per_shard' => 5000, // milliseconds
    'failure_strategy' => 'partial', // 'partial', 'all_or_nothing'
],
```

## Usage

### Using the Shardable Trait

Add the `Shardable` trait to your Eloquent models:

```php
use Hagios\LaravelShardRouter\Traits\Shardable;
use Hagios\LaravelShardRouter\Contracts\ShardableInterface;

class Order extends Model implements ShardableInterface
{
    use Shardable;

    // Optional: Override the shard key field
    protected $shardKey = 'user_id';

    // Optional: Override the sharding strategy
    protected $shardStrategy = 'lookup';

    // Optional: Custom shard context resolution
    public function resolveShardContext(): mixed
    {
        return $this->user_id ?? Auth::id();
    }
}
```

### Basic Query Routing

```php
// Automatically routes to the correct shard based on user ID
$order = Order::find($orderId);

// Query a specific shard
$orders = Order::onShard(1)->where('status', 'pending')->get();

// Query across all shards (scatter-gather)
$allOrders = Order::acrossShards()->where('status', 'pending')->get();
```

### Using the ShardRouter Facade

```php
use Hagios\LaravelShardRouter\Facades\ShardRouter;

// Resolve shard ID for a user
$shardId = ShardRouter::resolveShardId($userId);

// Execute query on a specific shard
$result = ShardRouter::onShard($shardId, function ($connection, $shardId) {
    return $connection->table('orders')->where('user_id', $userId)->get();
});

// Execute query across all shards
$results = ShardRouter::scatterGather(function ($connection, $shardId) {
    return $connection->table('orders')->where('status', 'active')->get();
});

// Execute aggregate across all shards
$totalOrders = ShardRouter::aggregate(function ($connection) {
    return $connection->table('orders')->count();
}, 'sum');
```

### Managing Shard Lookups

```php
use Hagios\LaravelShardRouter\Models\ShardLookup;

// Create a shard lookup entry
ShardLookup::createOrUpdateLookup('App\\Models\\User', $userId, $shardId);

// Find shard ID for a user
$shardId = ShardLookup::findShardId('App\\Models\\User', $userId);

// Delete a lookup entry
ShardLookup::deleteLookup('App\\Models\\User', $userId);
```

### Scatter-Gather with Merge Strategies

```php
// Merge all results (default)
$results = ShardRouter::scatterGather($query, null, 'merge');

// Union (merge and remove duplicates)
$results = ShardRouter::scatterGather($query, null, 'union');

// Sum aggregate values
$total = ShardRouter::scatterGather($query, null, 'sum');

// Other strategies: 'avg', 'min', 'max', 'count'
```

## Artisan Commands

### Run Migrations on Shards

```bash
# Migrate a specific shard
php artisan shard:migrate --shard=1

# Migrate all shards
php artisan shard:migrate --all
```

### Check Shard Health

```bash
php artisan shard:health
```

Output:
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
# Analyze lookup table distribution
php artisan shard:analyze

# Analyze specific table across shards
php artisan shard:analyze orders
```

## Advanced Usage

### Custom Shard Resolver

Create your own resolver by implementing `ShardResolverInterface`:

```php
use Hagios\LaravelShardRouter\Contracts\ShardResolverInterface;

class CustomResolver implements ShardResolverInterface
{
    public function resolve(mixed $context): string|int|null
    {
        // Your custom logic here
        return $shardId;
    }

    // Implement other required methods...
}
```

Bind it in your `AppServiceProvider`:

```php
$this->app->bind(
    \Hagios\LaravelShardRouter\Contracts\ShardResolverInterface::class,
    \App\Sharding\CustomResolver::class
);
```

### Custom Context Resolver

Create a context resolver to extract shard keys from different sources:

```php
use Hagios\LaravelShardRouter\Contracts\ContextResolverInterface;

class TenantContextResolver implements ContextResolverInterface
{
    public function resolveContext(): mixed
    {
        return request()->header('X-Tenant-ID');
    }

    public function canResolve(): bool
    {
        return request()->hasHeader('X-Tenant-ID');
    }

    public function priority(): int
    {
        return 200; // Higher priority = checked first
    }
}
```

Add it to your config:

```php
'context_resolvers' => [
    \App\Sharding\TenantContextResolver::class,
    \Hagios\LaravelShardRouter\Resolvers\AuthContextResolver::class,
],
```

### Custom Scatter-Gather Merger

```php
use Hagios\LaravelShardRouter\Mergers\DefaultMerger;

class CustomMerger extends DefaultMerger
{
    public function mergeResults(array $results, string $strategy = 'merge'): Collection
    {
        // Your custom merging logic
        return parent::mergeResults($results, $strategy);
    }
}
```

Update your config:

```php
'scatter_gather' => [
    'merger_class' => \App\Sharding\CustomMerger::class,
],
```

## Best Practices

### 1. Choose the Right Strategy

- **Lookup Table**: Best for flexibility and when you need to rebalance shards
- **Hash**: Best for stateless, evenly distributed data with no rebalancing needs
- **Custom**: For complex business logic or multi-tenancy

### 2. Avoid Cross-Shard Transactions

Cross-shard transactions are not supported. Design your schema to keep related data on the same shard.

### 3. Use Caching

Enable lookup caching to reduce database queries:

```php
'lookup' => [
    'cache_enabled' => true,
    'cache_ttl' => 3600,
],
```

### 4. Monitor Shard Distribution

Regularly check data distribution with `php artisan shard:analyze` to ensure balanced shards.

### 5. Handle Shard Failures Gracefully

Configure failure strategy based on your needs:

```php
'scatter_gather' => [
    'failure_strategy' => 'partial', // Continue with partial results
    // or 'all_or_nothing' for strict consistency
],
```

## Testing

Run the package tests:

```bash
composer test
```

## Performance Considerations

- **Connection Pooling**: Enabled by default to reuse database connections
- **Lazy Connections**: Only connect to shards when needed
- **Query Timeout**: Configure timeouts to prevent slow queries from blocking
- **Caching**: Use Redis for lookup caching in production

## Troubleshooting

### Shard Not Found Error

Ensure your shard is defined in `config/shard-router.php`:

```php
'shards' => [
    '1' => [/* config */],
],
```

### Cannot Resolve Shard Context

Make sure you have context resolvers configured or pass explicit context:

```php
$shardId = ShardRouter::resolveShardId($userId);
```

### Scatter-Gather Timeout

Increase timeout in config:

```php
'scatter_gather' => [
    'timeout_per_shard' => 10000, // milliseconds
],
```

## Contributing

Contributions are welcome! Please submit pull requests or open issues on GitHub.

## License

This package is open-source software licensed under the MIT license.

## Credits

- Emmanuel Oteng Wilson

## Support

For issues, questions, or suggestions, please open an issue on GitHub.
