<?php

namespace Tests\Feature\Attendance;

use App\Models\Client;
use App\Models\Event;
use App\Models\User;
use App\Services\AttendanceAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    // Create test events with varying attendance over time
    createTestData();
});

function createTestData()
{
    // Create events for the last 6 months
    $dates = [
        now()->subMonths(5),
        now()->subMonths(4),
        now()->subMonths(3),
        now()->subMonths(2),
        now()->subMonth(),
        now()->subWeeks(2),
        now()->subWeek(),
    ];

    foreach ($dates as $index => $date) {
        $event = Event::factory()->create([
            'name' => 'Event ' . ($index + 1),
            'event_date' => $date,
            'status' => 'completed',
        ]);

        // Create varying attendance rates
        $attended = 10 + ($index * 2); // Increasing attendance over time
        $didNotAttend = 15 - $index; // Decreasing no-shows

        Client::factory()->count($attended)->create([
            'event_id' => $event->id,
            'attendance_status' => 'attended',
        ]);

        Client::factory()->count($didNotAttend)->create([
            'event_id' => $event->id,
            'attendance_status' => 'did_not_attend',
        ]);
    }
}

test('displays analytics dashboard', function () {
    Volt::test('attendance.analytics')
        ->assertSee('Attendance Analytics')
        ->assertSee('Overall Metrics')
        ->assertSee('Attendance Trends')
        ->assertSee('Top Performers');
});

test('calculates overall attendance metrics correctly', function () {
    $response = Volt::test('attendance.analytics');

    // Check that overall metrics are calculated
    $response->assertSee('Total Events')
        ->assertSee('7') // 7 events created
        ->assertSee('Average Attendance Rate')
        ->assertSee('Total Participants');

    $metrics = $response->viewData('overallMetrics');
    expect($metrics)->toBeArray()
        ->and($metrics['total_events'])->toBe(7)
        ->and($metrics['total_participants'])->toBeGreaterThan(0)
        ->and($metrics['average_attendance_rate'])->toBeGreaterThan(0);
});

test('displays monthly attendance trends', function () {
    $response = Volt::test('attendance.analytics');

    $monthlyTrends = $response->viewData('monthlyTrends');
    expect($monthlyTrends)->toBeCollection()
        ->and($monthlyTrends->count())->toBeGreaterThan(0);

    // Check that trends data includes required fields
    $firstMonth = $monthlyTrends->first();
    expect($firstMonth)->toHaveKeys(['month', 'total_events', 'avg_attendance_rate']);
});

test('shows top performing events', function () {
    $response = Volt::test('attendance.analytics');

    $topEvents = $response->viewData('topEvents');
    expect($topEvents)->toBeCollection()
        ->and($topEvents->count())->toBeLessThanOrEqual(10); // Top 10 events

    // Verify events are sorted by attendance rate
    if ($topEvents->count() > 1) {
        $firstEvent = $topEvents->first();
        $secondEvent = $topEvents->skip(1)->first();
        expect($firstEvent->attendance_rate)->toBeGreaterThanOrEqual($secondEvent->attendance_rate);
    }
});

test('shows events with lowest attendance', function () {
    $response = Volt::test('attendance.analytics');

    $lowestEvents = $response->viewData('lowestAttendanceEvents');
    expect($lowestEvents)->toBeCollection()
        ->and($lowestEvents->count())->toBeLessThanOrEqual(10);

    // Verify events are sorted by attendance rate ascending
    if ($lowestEvents->count() > 1) {
        $firstEvent = $lowestEvents->first();
        $secondEvent = $lowestEvents->skip(1)->first();
        expect($firstEvent->attendance_rate)->toBeLessThanOrEqual($secondEvent->attendance_rate);
    }
});

test('filters analytics by date range', function () {
    $response = Volt::test('attendance.analytics')
        ->set('startDate', now()->subMonths(2)->format('Y-m-d'))
        ->set('endDate', now()->format('Y-m-d'));

    $metrics = $response->viewData('overallMetrics');
    expect($metrics['total_events'])->toBeLessThan(7); // Should be less than all events
});

test('caches analytics data for performance', function () {
    Cache::flush();

    // First request should calculate and cache
    $response1 = Volt::test('attendance.analytics');
    $metrics1 = $response1->viewData('overallMetrics');

    // Check cache was set
    $cacheKey = 'analytics_overall_' . now()->subMonths(6)->format('Y-m-d') . '_' . now()->format('Y-m-d');
    expect(Cache::has($cacheKey))->toBeTrue();

    // Second request should use cache
    $response2 = Volt::test('attendance.analytics');
    $metrics2 = $response2->viewData('overallMetrics');

    expect($metrics2)->toEqual($metrics1);
});

test('refreshes cache when requested', function () {
    Cache::flush();

    // Initial request
    $response1 = Volt::test('attendance.analytics');
    $metrics1 = $response1->viewData('overallMetrics');

    // Add new event
    $event = Event::factory()->create([
        'name' => 'New Event',
        'event_date' => now()->subDays(3),
        'status' => 'completed',
    ]);
    Client::factory()->count(20)->create([
        'event_id' => $event->id,
        'attendance_status' => 'attended',
    ]);

    // Refresh cache
    $response2 = Volt::test('attendance.analytics')
        ->call('refreshAnalytics');

    $metrics2 = $response2->viewData('overallMetrics');
    expect($metrics2['total_events'])->toBe(8); // Now 8 events
});

test('displays participant engagement metrics', function () {
    $response = Volt::test('attendance.analytics');

    $topParticipants = $response->viewData('topParticipants');
    expect($topParticipants)->toBeCollection();

    if ($topParticipants->count() > 0) {
        $participant = $topParticipants->first();
        expect($participant)->toHaveKeys([
            'email',
            'name',
            'events_attended',
            'personal_attendance_rate'
        ]);
    }
});

test('exports analytics data', function () {
    $response = Volt::test('attendance.analytics')
        ->call('exportAnalytics', 'csv');

    $response->assertDispatched('analytics-export-started')
        ->assertHasNoErrors();
});

test('shows attendance by day of week', function () {
    $response = Volt::test('attendance.analytics');

    $dayOfWeekStats = $response->viewData('dayOfWeekStats');
    expect($dayOfWeekStats)->toBeCollection()
        ->and($dayOfWeekStats->count())->toBeLessThanOrEqual(7);
});

test('shows attendance growth rate', function () {
    $response = Volt::test('attendance.analytics');

    $growthRate = $response->viewData('growthRate');
    expect($growthRate)->toBeNumeric();

    // Since we created increasing attendance over time, growth should be positive
    expect($growthRate)->toBeGreaterThan(0);
});

test('handles empty data gracefully', function () {
    // Delete all events
    Event::query()->delete();

    Volt::test('attendance.analytics')
        ->assertSee('No analytics data available')
        ->assertDontSee('Attendance Trends');
});

test('respects user permissions', function () {
    // Test with unauthenticated user
    $this->post('/logout');

    $response = $this->get('/attendance/analytics');
    $response->assertRedirect('/login');

    // Test with authenticated user
    $this->actingAs($this->user);
    $response = $this->get('/attendance/analytics');
    $response->assertOk();
});

test('analytics service calculates metrics correctly', function () {
    $service = app(AttendanceAnalyticsService::class);

    $metrics = $service->getOverallMetrics(
        now()->subMonths(6)->format('Y-m-d'),
        now()->format('Y-m-d')
    );

    expect($metrics)->toHaveKeys([
        'total_events',
        'total_participants',
        'total_attended',
        'total_did_not_attend',
        'average_attendance_rate'
    ])
    ->and($metrics['total_events'])->toBe(7)
    ->and($metrics['average_attendance_rate'])->toBeGreaterThan(0);
});

test('analytics service handles cache properly', function () {
    $service = app(AttendanceAnalyticsService::class);

    Cache::flush();

    // First call should cache
    $metrics1 = $service->getOverallMetrics(
        now()->subMonths(3)->format('Y-m-d'),
        now()->format('Y-m-d')
    );

    // Second call should use cache
    $metrics2 = $service->getOverallMetrics(
        now()->subMonths(3)->format('Y-m-d'),
        now()->format('Y-m-d')
    );

    expect($metrics2)->toEqual($metrics1);

    // Clear cache
    $service->clearCache();

    // Verify cache is cleared
    $cacheKey = 'analytics_overall_' . now()->subMonths(3)->format('Y-m-d') . '_' . now()->format('Y-m-d');
    expect(Cache::has($cacheKey))->toBeFalse();
});

test('chart data is properly formatted for Chart.js', function () {
    $response = Volt::test('attendance.analytics');

    $chartData = $response->viewData('chartData');
    expect($chartData)->toHaveKeys(['labels', 'datasets'])
        ->and($chartData['labels'])->toBeArray()
        ->and($chartData['datasets'])->toBeArray()
        ->and($chartData['datasets'][0])->toHaveKeys(['label', 'data', 'backgroundColor', 'borderColor']);
});