<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Hagios\LaravelShardRouter\Facades\ShardRouter;

class ShardMigrateCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'shard:migrate
                            {--shard= : The specific shard ID to migrate}
                            {--all : Migrate all shards}
                            {--force : Force the operation to run in production}';

    /**
     * The console command description.
     */
    protected $description = 'Run migrations on one or all shard databases';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $shardId = $this->option('shard');
        $all = $this->option('all');

        if (!$shardId && !$all) {
            $this->error('Please specify either --shard=ID or --all');
            return self::FAILURE;
        }

        $shards = $all ? ShardRouter::getAvailableShards() : [$shardId];

        foreach ($shards as $id) {
            if (!ShardRouter::shardExists($id)) {
                $this->error("Shard '{$id}' does not exist");
                continue;
            }

            $this->info("Running migrations on shard {$id}...");

            $connectionName = "shard_{$id}";

            Artisan::call('migrate', [
                '--database' => $connectionName,
                '--force' => $this->option('force'),
            ]);

            $this->line(Artisan::output());
        }

        $this->info('Shard migrations completed!');

        return self::SUCCESS;
    }
}
