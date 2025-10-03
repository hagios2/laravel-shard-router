<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Models;

use Illuminate\Database\Eloquent\Model;

class ShardLookup extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'shard_lookups';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'model_type',
        'model_id',
        'shard_id',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'model_id' => 'integer',
    ];

    /**
     * Get the connection name for the model.
     */
    public function getConnectionName(): ?string
    {
        return config('shard-router.lookup.connection');
    }

    /**
     * Create or update a shard lookup entry.
     */
    public static function createOrUpdateLookup(string $modelType, int|string $modelId, int|string $shardId): self
    {
        return static::updateOrCreate(
            [
                'model_type' => $modelType,
                'model_id' => $modelId,
            ],
            [
                'shard_id' => $shardId,
            ]
        );
    }

    /**
     * Find the shard ID for a given model.
     */
    public static function findShardId(string $modelType, int|string $modelId): ?string
    {
        $lookup = static::where('model_type', $modelType)
            ->where('model_id', $modelId)
            ->first();

        return $lookup?->shard_id;
    }

    /**
     * Delete a shard lookup entry.
     */
    public static function deleteLookup(string $modelType, int|string $modelId): bool
    {
        return static::where('model_type', $modelType)
            ->where('model_id', $modelId)
            ->delete() > 0;
    }
}
