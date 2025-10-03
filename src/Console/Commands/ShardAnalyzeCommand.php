<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Console\Commands;

use Illuminate\Console\Command;
use Hagios\LaravelShardRouter\Facades\ShardRouter;
use Hagios\LaravelShardRouter\Models\ShardLookup;

class ShardAnalyzeCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'shard:analyze
                            {table? : The table to analyze across shards}';

    /**
     * The console command description.
     */
    protected $description = 'Analyze data distribution across shards';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $table = $this->argument('table');

        $this->info('Analyzing shard distribution...');
        $this->newLine();

        // Show lookup table distribution
        $this->showLookupDistribution();
        $this->newLine();

        // If table specified, show distribution for that table
        if ($table) {
            $this->showTableDistribution($table);
        }

        return self::SUCCESS;
    }

    /**
     * Show distribution in the lookup table.
     */
    protected function showLookupDistribution(): void
    {
        $this->info('Lookup Table Distribution:');

        try {
            $distribution = ShardLookup::query()
                ->selectRaw('shard_id, COUNT(*) as count')
                ->groupBy('shard_id')
                ->orderBy('shard_id')
                ->get();

            $total = $distribution->sum('count');

            $headers = ['Shard ID', 'Records', 'Percentage'];
            $rows = [];

            foreach ($distribution as $row) {
                $percentage = $total > 0 ? round(($row->count / $total) * 100, 2) : 0;
                $rows[] = [
                    $row->shard_id,
                    number_format($row->count),
                    $percentage . '%',
                ];
            }

            $rows[] = ['Total', number_format($total), '100%'];

            $this->table($headers, $rows);
        } catch (\Throwable $e) {
            $this->error('Could not analyze lookup table: ' . $e->getMessage());
        }
    }

    /**
     * Show distribution for a specific table across shards.
     */
    protected function showTableDistribution(string $table): void
    {
        $this->info("Table '{$table}' Distribution Across Shards:");

        $shards = ShardRouter::getAvailableShards();
        $headers = ['Shard ID', 'Records'];
        $rows = [];
        $total = 0;

        foreach ($shards as $shardId) {
            try {
                $count = ShardRouter::connection($shardId)
                    ->table($table)
                    ->count();

                $rows[] = [$shardId, number_format($count)];
                $total += $count;
            } catch (\Throwable $e) {
                $rows[] = [$shardId, '<fg=red>Error: ' . $e->getMessage() . '</>'];
            }
        }

        $rows[] = ['Total', number_format($total)];

        $this->table($headers, $rows);
    }
}
