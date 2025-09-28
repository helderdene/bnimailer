<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Tests\TestCase;

class HorizonTest extends TestCase
{
    /**
     * Test Horizon dashboard is accessible.
     */
    public function test_horizon_dashboard_is_accessible(): void
    {
        // Set the app environment to local for the gate check
        app()->detectEnvironment(fn () => 'local');

        $response = $this->get('/horizon');

        // In local environment, should be accessible
        $response->assertOk();
        $response->assertSee('Horizon');
    }

    /**
     * Test Horizon configuration is loaded.
     */
    public function test_horizon_configuration_is_loaded(): void
    {
        $config = config('horizon');

        $this->assertNotNull($config);
        $this->assertArrayHasKey('defaults', $config);
        $this->assertArrayHasKey('environments', $config);
        $this->assertEquals('redis', $config['defaults']['supervisor-1']['connection']);
    }

    /**
     * Test queue priorities are configured.
     */
    public function test_queue_priorities_are_configured(): void
    {
        $queues = config('horizon.defaults.supervisor-1.queue');

        $this->assertContains('high', $queues);
        $this->assertContains('default', $queues);
        $this->assertContains('low', $queues);
    }

    /**
     * Test Redis connection for Horizon.
     */
    public function test_redis_connection_for_horizon(): void
    {
        $connection = config('horizon.use');

        $this->assertEquals('default', $connection);

        // In testing environment, queue.default might be different
        // Check that Redis is available as a queue connection
        $this->assertArrayHasKey('redis', config('queue.connections'));
        $this->assertEquals('redis', config('queue.connections.redis.driver'));
    }

    /**
     * Test Horizon supervisor configuration for different environments.
     */
    public function test_horizon_supervisor_configuration(): void
    {
        // Test local configuration
        $localConfig = config('horizon.environments.local.supervisor-1');
        $this->assertArrayHasKey('maxProcesses', $localConfig);
        $this->assertEquals(3, $localConfig['maxProcesses']);

        // Test production configuration
        $prodConfig = config('horizon.environments.production.supervisor-1');
        $this->assertArrayHasKey('maxProcesses', $prodConfig);
        $this->assertEquals(10, $prodConfig['maxProcesses']);

        // Test production has separate supervisor for low priority
        $prodLowConfig = config('horizon.environments.production.supervisor-2');
        $this->assertNotNull($prodLowConfig);
        $this->assertContains('low', $prodLowConfig['queue']);
    }
}