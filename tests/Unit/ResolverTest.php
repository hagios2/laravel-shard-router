<?php

declare(strict_types=1);

namespace Hagios\LaravelShardRouter\Tests\Unit;

use Hagios\LaravelShardRouter\Tests\TestCase;
use Hagios\LaravelShardRouter\Resolvers\DefaultResolver;

class ResolverTest extends TestCase
{
    protected DefaultResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new DefaultResolver();
    }

    /** @test */
    public function it_can_get_available_shards(): void
    {
        $shards = $this->resolver->getAvailableShards();

        $this->assertIsArray($shards);
        $this->assertContains('1', $shards);
        $this->assertContains('2', $shards);
    }

    /** @test */
    public function it_can_check_if_shard_exists(): void
    {
        $this->assertTrue($this->resolver->shardExists('1'));
        $this->assertTrue($this->resolver->shardExists('2'));
        $this->assertFalse($this->resolver->shardExists('999'));
    }

    /** @test */
    public function it_can_resolve_shard_using_hash_strategy(): void
    {
        config(['shard-router.strategy' => 'hash']);
        config(['shard-router.hash.num_shards' => 2]);

        $shardId = $this->resolver->resolveFromKey(123);

        $this->assertNotNull($shardId);
        $this->assertIsInt($shardId);
        $this->assertGreaterThan(0, $shardId);
        $this->assertLessThanOrEqual(2, $shardId);
    }

    /** @test */
    public function it_returns_null_for_null_context(): void
    {
        $shardId = $this->resolver->resolve(null);

        $this->assertNull($shardId);
    }
}
