<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Console\Commands;

use Illuminate\Console\Command;
use Hagios\LaravelShardRouter\Facades\ShardRouter;

class ShardHealthCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'shard:health';

    /**
     * The console command description.
     */
    protected $description = 'Check the health and connectivity of all shard databases';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $shards = ShardRouter::getAvailableShards();

        if (empty($shards)) {
            $this->warn('No shards configured');
            return self::SUCCESS;
        }

        $this->info('Checking shard health...');
        $this->newLine();

        $headers = ['Shard ID', 'Status', 'Connection', 'Response Time'];
        $rows = [];

        foreach ($shards as $shardId) {
            $startTime = microtime(true);
            $status = 'OK';
            $connection = "shard_{$shardId}";

            try {
                ShardRouter::connection($shardId)->getPdo();
                $responseTime = round((microtime(true) - $startTime) * 1000, 2) . 'ms';
            } catch (\Throwable $e) {
                $status = 'FAILED';
                $responseTime = $e->getMessage();
            }

            $rows[] = [
                $shardId,
                $status === 'OK' ? '<fg=green>OK</>' : '<fg=red>FAILED</>',
                $connection,
                $responseTime,
            ];
        }

        $this->table($headers, $rows);

        return self::SUCCESS;
    }
}
