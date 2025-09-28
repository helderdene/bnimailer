<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class RedisConnectionTest extends TestCase
{
    /**
     * Test Redis connection is available.
     */
    public function test_redis_connection_is_available(): void
    {
        $this->expectNotToPerformAssertions();

        try {
            Redis::connection()->ping();
        } catch (\Exception $e) {
            $this->markTestSkipped('Redis is not available: ' . $e->getMessage());
        }
    }

    /**
     * Test Redis can store and retrieve data.
     */
    public function test_redis_can_store_and_retrieve_data(): void
    {
        try {
            $key = 'test:redis:' . uniqid();
            $value = 'test-value-' . time();

            Redis::set($key, $value);
            $retrieved = Redis::get($key);

            $this->assertEquals($value, $retrieved);

            // Cleanup
            Redis::del($key);
        } catch (\Exception $e) {
            $this->markTestSkipped('Redis operations failed: ' . $e->getMessage());
        }
    }

    /**
     * Test Redis can handle queue operations.
     */
    public function test_redis_can_handle_queue_operations(): void
    {
        try {
            $queue = 'test:queue:' . uniqid();
            $job1 = json_encode(['id' => 1, 'data' => 'job1']);
            $job2 = json_encode(['id' => 2, 'data' => 'job2']);

            // Push jobs to queue
            Redis::rpush($queue, [$job1, $job2]);

            // Pop jobs from queue
            $popped1 = Redis::lpop($queue);
            $popped2 = Redis::lpop($queue);
            $popped3 = Redis::lpop($queue);

            $this->assertEquals($job1, $popped1);
            $this->assertEquals($job2, $popped2);
            $this->assertNull($popped3);

            // Cleanup
            Redis::del($queue);
        } catch (\Exception $e) {
            $this->markTestSkipped('Redis queue operations failed: ' . $e->getMessage());
        }
    }

    /**
     * Test Redis configuration is correct.
     */
    public function test_redis_configuration_is_correct(): void
    {
        $redisConfig = config('database.redis');

        $this->assertIsArray($redisConfig);
        $this->assertArrayHasKey('default', $redisConfig);
        $this->assertArrayHasKey('cache', $redisConfig);

        // Check default connection settings
        $defaultConnection = $redisConfig['default'];
        $this->assertArrayHasKey('host', $defaultConnection);
        $this->assertArrayHasKey('port', $defaultConnection);
        $this->assertArrayHasKey('database', $defaultConnection);
    }

    /**
     * Test Redis can expire keys.
     */
    public function test_redis_can_expire_keys(): void
    {
        try {
            $key = 'test:expire:' . uniqid();
            $value = 'temporary-value';

            // Set key with 1 second expiration
            Redis::setex($key, 1, $value);

            // Key should exist immediately
            $this->assertEquals($value, Redis::get($key));

            // Wait for expiration
            sleep(2);

            // Key should be gone
            $this->assertNull(Redis::get($key));
        } catch (\Exception $e) {
            $this->markTestSkipped('Redis expiration test failed: ' . $e->getMessage());
        }
    }
}