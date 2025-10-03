<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Shard Router Enabled
    |--------------------------------------------------------------------------
    |
    | Enable or disable the shard router globally.
    |
    */
    'enabled' => env('SHARD_ROUTER_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Sharding Strategy
    |--------------------------------------------------------------------------
    |
    | The default strategy for determining which shard to route queries to.
    | Supported: "lookup", "hash", "custom"
    |
    */
    'strategy' => env('SHARD_ROUTER_STRATEGY', 'lookup'),

    /*
    |--------------------------------------------------------------------------
    | Lookup Strategy Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the central lookup table strategy.
    |
    */
    'lookup' => [
        'connection' => env('SHARD_LOOKUP_CONNECTION', 'mysql'),
        'model' => \Hagios\LaravelShardRouter\Models\ShardLookup::class,
        'table' => 'shard_lookups',
        'cache_enabled' => env('SHARD_LOOKUP_CACHE_ENABLED', true),
        'cache_ttl' => env('SHARD_LOOKUP_CACHE_TTL', 3600), // seconds
        'cache_driver' => env('SHARD_LOOKUP_CACHE_DRIVER', null), // null = default
    ],

    /*
    |--------------------------------------------------------------------------
    | Hash Strategy Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for hash-based sharding (algorithmic).
    |
    */
    'hash' => [
        'function' => env('SHARD_HASH_FUNCTION', 'crc32'), // crc32, md5, sha1
        'num_shards' => env('SHARD_HASH_NUM_SHARDS', 4),
    ],

    /*
    |--------------------------------------------------------------------------
    | Scatter-Gather Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for queries that need to execute across multiple shards.
    |
    */
    'scatter_gather' => [
        'enabled' => env('SHARD_SCATTER_GATHER_ENABLED', true),
        'merger_class' => \Hagios\LaravelShardRouter\Mergers\DefaultMerger::class,
        'max_concurrent' => env('SHARD_SCATTER_MAX_CONCURRENT', 5),
        'timeout_per_shard' => env('SHARD_SCATTER_TIMEOUT', 5000), // milliseconds
        'failure_strategy' => env('SHARD_SCATTER_FAILURE_STRATEGY', 'partial'), // partial, all_or_nothing
        'parallel_execution' => env('SHARD_SCATTER_PARALLEL', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Sharding Model and Field
    |--------------------------------------------------------------------------
    |
    | The default model and field used for determining the shard key.
    | This is typically the User model and its ID field.
    |
    */
    'default_model' => env('SHARD_DEFAULT_MODEL', 'App\\Models\\User'),
    'default_field' => env('SHARD_DEFAULT_FIELD', 'id'),

    /*
    |--------------------------------------------------------------------------
    | Shard Resolver
    |--------------------------------------------------------------------------
    |
    | The class responsible for resolving which shard to use for a given context.
    | You can override this with your custom implementation.
    |
    */
    'shard_resolver' => \Hagios\LaravelShardRouter\Resolvers\DefaultResolver::class,

    /*
    |--------------------------------------------------------------------------
    | Context Resolvers
    |--------------------------------------------------------------------------
    |
    | Array of context resolver classes that determine the shard context.
    | These are checked in order until one returns a valid context.
    |
    */
    'context_resolvers' => [
        \Hagios\LaravelShardRouter\Resolvers\AuthContextResolver::class,
        \Hagios\LaravelShardRouter\Resolvers\RequestContextResolver::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Shard Connections
    |--------------------------------------------------------------------------
    |
    | Define all available shard database connections. Each shard should have
    | a unique identifier and complete database connection configuration.
    |
    */
    'shards' => [
        '1' => [
            'driver' => env('SHARD_1_DB_DRIVER', 'mysql'),
            'host' => env('SHARD_1_DB_HOST', '127.0.0.1'),
            'port' => env('SHARD_1_DB_PORT', '3306'),
            'database' => env('SHARD_1_DB_DATABASE', 'app_shard_1'),
            'username' => env('SHARD_1_DB_USERNAME', 'root'),
            'password' => env('SHARD_1_DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ],
        '2' => [
            'driver' => env('SHARD_2_DB_DRIVER', 'mysql'),
            'host' => env('SHARD_2_DB_HOST', '127.0.0.1'),
            'port' => env('SHARD_2_DB_PORT', '3306'),
            'database' => env('SHARD_2_DB_DATABASE', 'app_shard_2'),
            'username' => env('SHARD_2_DB_USERNAME', 'root'),
            'password' => env('SHARD_2_DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Shard Discovery
    |--------------------------------------------------------------------------
    |
    | Configuration for dynamically discovering available shards.
    |
    */
    'discovery' => [
        'mode' => env('SHARD_DISCOVERY_MODE', 'static'), // static, dynamic, service
        'refresh_interval' => env('SHARD_DISCOVERY_REFRESH', 60), // seconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Configuration
    |--------------------------------------------------------------------------
    |
    | Performance-related settings for shard routing.
    |
    */
    'performance' => [
        'lazy_connections' => env('SHARD_LAZY_CONNECTIONS', true),
        'connection_pool_size' => env('SHARD_CONNECTION_POOL_SIZE', 10),
        'query_timeout' => env('SHARD_QUERY_TIMEOUT', 30000), // milliseconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Transaction Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for handling transactions across shards.
    |
    */
    'transactions' => [
        'cross_shard_enabled' => env('SHARD_CROSS_SHARD_TRANSACTIONS', false),
        'saga_pattern_support' => env('SHARD_SAGA_PATTERN', false),
        'warn_on_cross_shard' => env('SHARD_WARN_CROSS_SHARD', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    |
    | Security-related settings for shard access.
    |
    */
    'security' => [
        'validate_shard_access' => env('SHARD_VALIDATE_ACCESS', true),
        'connection_pooling' => env('SHARD_CONNECTION_POOLING', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging and Monitoring
    |--------------------------------------------------------------------------
    |
    | Configure logging and monitoring for shard operations.
    |
    */
    'logging' => [
        'enabled' => env('SHARD_LOGGING_ENABLED', false),
        'channel' => env('SHARD_LOG_CHANNEL', 'stack'),
        'log_queries' => env('SHARD_LOG_QUERIES', false),
        'log_shard_resolution' => env('SHARD_LOG_RESOLUTION', false),
    ],
];
