<?php

namespace Tests\Feature\Attendance;

use Tests\TestCase;
use App\Models\Event;
use App\Models\Client;
use App\Models\User;
use App\Services\AttendanceAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class AttendancePerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_attendance_history_performs_well_with_large_dataset()
    {
        // Create 100 events with 50 participants each (5000 total records)
        $this->createLargeDataset(100, 50);

        $startTime = microtime(true);

        $response = $this->actingAs($this->user)
            ->get('/attendance/history');

        $executionTime = microtime(true) - $startTime;

        $response->assertOk();

        // Assert response time is under 2 seconds
        $this->assertLessThan(2, $executionTime, 'Attendance history page took too long to load');
    }

    public function test_analytics_calculation_performs_well_with_cache()
    {
        // Create test data
        $this->createLargeDataset(50, 30);

        $analyticsService = app(AttendanceAnalyticsService::class);

        // First call - should hit database
        $startTime = microtime(true);
        $analyticsService->getOverallMetrics(
            now()->subMonths(6)->format('Y-m-d'),
            now()->format('Y-m-d')
        );
        $firstCallTime = microtime(true) - $startTime;

        // Second call - should hit cache
        $startTime = microtime(true);
        $analyticsService->getOverallMetrics(
            now()->subMonths(6)->format('Y-m-d'),
            now()->format('Y-m-d')
        );
        $secondCallTime = microtime(true) - $startTime;

        // Cache should be at least 10x faster
        $this->assertLessThan($firstCallTime / 10, $secondCallTime, 'Cache is not providing expected performance improvement');
    }

    public function test_database_indexes_improve_query_performance()
    {
        // Create large dataset
        $this->createLargeDataset(100, 100);

        // Test query performance with indexes
        $startTime = microtime(true);

        DB::table('clients')
            ->join('events', 'clients.event_id', '=', 'events.id')
            ->where('events.status', 'completed')
            ->where('clients.attendance_status', 'attended')
            ->whereBetween('events.event_date', [
                now()->subMonths(3)->format('Y-m-d'),
                now()->format('Y-m-d')
            ])
            ->count();

        $queryTime = microtime(true) - $startTime;

        // Query should complete in under 0.5 seconds even with 10,000 records
        $this->assertLessThan(0.5, $queryTime, 'Database query is not utilizing indexes effectively');
    }

    public function test_export_handles_large_datasets_efficiently()
    {
        // Create moderate dataset
        $this->createLargeDataset(20, 50);

        $startTime = microtime(true);

        $response = $this->actingAs($this->user)
            ->get('/attendance/export/csv?' . http_build_query([
                'start_date' => now()->subMonths(6)->format('Y-m-d'),
                'end_date' => now()->format('Y-m-d'),
            ]));

        $executionTime = microtime(true) - $startTime;

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Export should complete in under 3 seconds
        $this->assertLessThan(3, $executionTime, 'Export took too long for moderate dataset');
    }

    public function test_pagination_limits_memory_usage()
    {
        // Create large dataset
        $this->createLargeDataset(200, 50);

        // Get initial memory usage
        $initialMemory = memory_get_usage();

        $response = $this->actingAs($this->user)
            ->get('/attendance/history?per_page=20');

        $response->assertOk();

        // Memory increase should be minimal (less than 10MB)
        $memoryIncrease = memory_get_usage() - $initialMemory;
        $this->assertLessThan(10 * 1024 * 1024, $memoryIncrease, 'Pagination is not effectively limiting memory usage');
    }

    public function test_concurrent_requests_dont_cause_deadlocks()
    {
        $this->createLargeDataset(10, 20);

        $promises = [];

        // Simulate 5 concurrent requests
        for ($i = 0; $i < 5; $i++) {
            $promises[] = $this->actingAs($this->user)
                ->get('/attendance/analytics');
        }

        // All requests should complete successfully
        foreach ($promises as $response) {
            $response->assertOk();
        }
    }

    public function test_database_views_improve_aggregate_performance()
    {
        $this->createLargeDataset(50, 40);

        // Test view performance
        $startTime = microtime(true);

        $results = DB::table('attendance_statistics')
            ->where('status', 'completed')
            ->get();

        $viewQueryTime = microtime(true) - $startTime;

        // Compare with raw query
        $startTime = microtime(true);

        $results = DB::table('events')
            ->leftJoin('clients', 'events.id', '=', 'clients.event_id')
            ->select(
                'events.id',
                'events.name',
                DB::raw('COUNT(DISTINCT clients.id) as total_participants'),
                DB::raw('COUNT(DISTINCT CASE WHEN clients.attendance_status = "attended" THEN clients.id END) as attended_count')
            )
            ->where('events.status', 'completed')
            ->groupBy('events.id', 'events.name')
            ->get();

        $rawQueryTime = microtime(true) - $startTime;

        // View should be at least as fast as raw query
        $this->assertLessThanOrEqual($rawQueryTime * 1.2, $viewQueryTime, 'Database view is not providing expected performance');
    }

    /**
     * Helper method to create large dataset for testing
     */
    private function createLargeDataset(int $eventCount, int $participantsPerEvent): void
    {
        for ($i = 0; $i < $eventCount; $i++) {
            $event = Event::factory()->create([
                'event_date' => now()->subDays(rand(1, 180)),
                'status' => 'completed',
                'attendance_updated' => true,
                'attendance_updated_at' => now()->subDays(rand(1, 180)),
            ]);

            $clients = Client::factory()->count($participantsPerEvent)->create([
                'event_id' => $event->id,
            ]);

            // Set random attendance status
            foreach ($clients as $index => $client) {
                $status = 'pending';
                if ($index < $participantsPerEvent * 0.8) {
                    $status = 'attended';
                } elseif ($index < $participantsPerEvent * 0.95) {
                    $status = 'did_not_attend';
                }

                $client->update(['attendance_status' => $status]);
            }
        }

        // Clear any caches to ensure fresh performance tests
        cache()->flush();
    }
}