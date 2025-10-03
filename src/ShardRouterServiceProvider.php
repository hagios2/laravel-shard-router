<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\DatabaseManager;
use Hagios\LaravelShardRouter\Contracts\ShardResolverInterface;
use Hagios\LaravelShardRouter\Contracts\ScatterGatherInterface;
use Hagios\LaravelShardRouter\Resolvers\DefaultResolver;
use Hagios\LaravelShardRouter\Mergers\DefaultMerger;
use Hagios\LaravelShardRouter\Console\Commands\ShardMigrateCommand;
use Hagios\LaravelShardRouter\Console\Commands\ShardHealthCommand;
use Hagios\LaravelShardRouter\Console\Commands\ShardAnalyzeCommand;

class ShardRouterServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/shard-router.php',
            'shard-router'
        );

        $this->registerBindings();
        $this->registerShardConnections();
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/shard-router.php' => config_path('shard-router.php'),
        ], 'shard-router-config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'shard-router-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ShardMigrateCommand::class,
                ShardHealthCommand::class,
                ShardAnalyzeCommand::class,
            ]);
        }

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    /**
     * Register package bindings.
     */
    protected function registerBindings(): void
    {
        // Bind the shard resolver
        $this->app->singleton(ShardResolverInterface::class, function ($app) {
            $resolverClass = config('shard-router.shard_resolver', DefaultResolver::class);
            return $app->make($resolverClass);
        });

        // Bind the scatter-gather interface
        $this->app->singleton(ScatterGatherInterface::class, function ($app) {
            $mergerClass = config('shard-router.scatter_gather.merger_class', DefaultMerger::class);
            return $app->make($mergerClass);
        });

        // Bind the main ShardRouter service
        $this->app->singleton('shard-router', function ($app) {
            return new ShardRouter(
                $app->make(ShardResolverInterface::class),
                $app->make(ScatterGatherInterface::class),
                $app->make(DatabaseManager::class)
            );
        });
    }

    /**
     * Register shard database connections.
     */
    protected function registerShardConnections(): void
    {
        if (!config('shard-router.enabled', true)) {
            return;
        }

        $shards = config('shard-router.shards', []);

        foreach ($shards as $shardId => $config) {
            $connectionName = "shard_{$shardId}";
            config(["database.connections.{$connectionName}" => $config]);
        }
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [
            'shard-router',
            ShardResolverInterface::class,
            ScatterGatherInterface::class,
        ];
    }
}
