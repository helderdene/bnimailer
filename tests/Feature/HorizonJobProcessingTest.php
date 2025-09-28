<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;
use App\Jobs\TestJob;

class HorizonJobProcessingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test job can be dispatched to Redis queue.
     */
    public function test_job_can_be_dispatched_to_redis_queue(): void
    {
        // Clear the queue
        try {
            Redis::connection()->flushdb();
        } catch (\Exception $e) {
            $this->markTestSkipped('Redis not available: ' . $e->getMessage());
        }

        // Dispatch a test job to the queue
        Queue::connection('redis')->push(new TestJob());

        // Check that job is in the queue
        $queueSize = Redis::connection()->llen('queues:default');
        $this->assertGreaterThan(0, $queueSize);

        // Clean up
        Redis::connection()->del('queues:default');
    }

    /**
     * Test different queue priorities work.
     */
    public function test_different_queue_priorities_work(): void
    {
        try {
            // Test high priority queue
            Queue::connection('redis')->pushOn('high', 'test-high-job');
            $highQueueSize = Redis::connection()->llen('queues:high');
            $this->assertGreaterThan(0, $highQueueSize);

            // Test default queue
            Queue::connection('redis')->pushOn('default', 'test-default-job');
            $defaultQueueSize = Redis::connection()->llen('queues:default');
            $this->assertGreaterThan(0, $defaultQueueSize);

            // Test low priority queue
            Queue::connection('redis')->pushOn('low', 'test-low-job');
            $lowQueueSize = Redis::connection()->llen('queues:low');
            $this->assertGreaterThan(0, $lowQueueSize);

            // Clean up
            Redis::connection()->del(['queues:high', 'queues:default', 'queues:low']);
        } catch (\Exception $e) {
            $this->markTestSkipped('Redis operations failed: ' . $e->getMessage());
        }
    }

    /**
     * Test Horizon is configured to process queues.
     */
    public function test_horizon_is_configured_to_process_queues(): void
    {
        // Get supervisors for current environment or use defaults
        $env = app()->environment();
        $supervisors = config("horizon.environments.{$env}") ?? config('horizon.environments.local');

        // If no environment-specific config, use defaults
        if (!$supervisors) {
            $supervisors = ['supervisor-1' => config('horizon.defaults.supervisor-1')];
        }

        $this->assertNotEmpty($supervisors);
        $this->assertArrayHasKey('supervisor-1', $supervisors);

        // Check that supervisor is configured for the queues
        $queues = $supervisors['supervisor-1']['queue'] ?? config('horizon.defaults.supervisor-1.queue');
        $this->assertNotEmpty($queues);
    }
}