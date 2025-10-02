<?php

namespace Tests\Feature;

use App\Models\HorizonAlertHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Laravel\Horizon\Contracts\MetricsRepository;
use Laravel\Horizon\Contracts\WorkloadRepository;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class QueueHealthWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock Horizon repositories since they require Redis
        $this->mockHorizonRepositories();
    }

    protected function mockHorizonRepositories(): void
    {
        // Mock Master Supervisor
        $masterSupervisor = Mockery::mock(MasterSupervisorRepository::class);
        $masterSupervisor->shouldReceive('all')->andReturn([
            (object)['status' => 'running'],
        ]);
        $this->app->instance(MasterSupervisorRepository::class, $masterSupervisor);

        // Mock Job Repository
        $jobRepository = Mockery::mock(JobRepository::class);
        $jobRepository->shouldReceive('countRecentlyFailed')->andReturn(5);
        $jobRepository->shouldReceive('countRecent')->andReturn(100);
        $this->app->instance(JobRepository::class, $jobRepository);

        // Mock Metrics Repository
        $metrics = Mockery::mock(MetricsRepository::class);
        $metrics->shouldReceive('jobsProcessedPerMinute')->andReturn(25.5);
        $this->app->instance(MetricsRepository::class, $metrics);

        // Mock Workload Repository
        $workload = Mockery::mock(WorkloadRepository::class);
        $workload->shouldReceive('get')->andReturn([
            'default' => [
                'length' => 10,
                'processes' => 2,
                'wait' => 1.5,
            ],
            'emails' => [
                'length' => 25,
                'processes' => 3,
                'wait' => 2.3,
            ],
        ]);
        $this->app->instance(WorkloadRepository::class, $workload);
    }

    /**
     * Test that the queue health widget loads on dashboard.
     */
    public function test_queue_health_widget_loads_on_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Queue Health');
        $response->assertSeeLivewire('queue-health-widget');
    }

    /**
     * Test that the widget displays correct queue statistics.
     */
    public function test_widget_displays_queue_statistics(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertSee('Queue Health')
            ->assertSee('35') // Total pending jobs (10 + 25)
            ->assertSee('100') // Recent jobs
            ->assertSee('5') // Failed jobs
            ->assertSee('25.5') // Jobs per minute
            ->assertSee('Running') // Status
            ->assertSee('default') // Queue name
            ->assertSee('emails'); // Queue name
    }

    /**
     * Test that the widget shows alerts when present.
     */
    public function test_widget_displays_unresolved_alerts(): void
    {
        $user = User::factory()->create();

        // Create unresolved alerts
        HorizonAlertHistory::factory()->count(3)->create([
            'resolved_at' => null,
        ]);

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertSee('3 Alerts');
    }

    /**
     * Test that the widget handles no alerts correctly.
     */
    public function test_widget_handles_no_alerts(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertDontSee('Alert');
    }

    /**
     * Test that the widget can be refreshed.
     */
    public function test_widget_can_be_refreshed(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->call('refreshHealth')
            ->assertSee('Queue Health');
    }

    /**
     * Test that the widget shows different statuses correctly.
     */
    public function test_widget_shows_different_statuses(): void
    {
        $user = User::factory()->create();

        // Test paused status
        $masterSupervisor = Mockery::mock(MasterSupervisorRepository::class);
        $masterSupervisor->shouldReceive('all')->andReturn([
            (object)['status' => 'paused'],
        ]);
        $this->app->instance(MasterSupervisorRepository::class, $masterSupervisor);

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertSee('Paused');

        // Test inactive status
        $masterSupervisor = Mockery::mock(MasterSupervisorRepository::class);
        $masterSupervisor->shouldReceive('all')->andReturn([]);
        $this->app->instance(MasterSupervisorRepository::class, $masterSupervisor);

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertSee('Inactive');
    }

    /**
     * Test that the widget handles errors gracefully.
     */
    public function test_widget_handles_errors_gracefully(): void
    {
        $user = User::factory()->create();

        // Mock a repository to throw an exception
        $masterSupervisor = Mockery::mock(MasterSupervisorRepository::class);
        $masterSupervisor->shouldReceive('all')->andThrow(new \Exception('Connection error'));
        $this->app->instance(MasterSupervisorRepository::class, $masterSupervisor);

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertSet('status', 'error');
    }

    /**
     * Test that queue workload details are displayed.
     */
    public function test_widget_displays_queue_workload_details(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertSee('Queue Status')
            ->assertSee('10 pending') // Default queue
            ->assertSee('25 pending') // Emails queue
            ->assertSee('2 processes') // Default queue processes
            ->assertSee('3 processes') // Emails queue processes
            ->assertSee('1.5s wait') // Default queue wait
            ->assertSee('2.3s wait'); // Emails queue wait
    }

    /**
     * Test that links to Horizon dashboard are present.
     */
    public function test_widget_contains_horizon_dashboard_links(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('queue-health-widget')
            ->assertSee('View Horizon Dashboard')
            ->assertSee('href="/horizon"', false)
            ->assertSee('View Failed Jobs') // When there are failed jobs
            ->assertSee('href="/horizon/failed"', false);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}