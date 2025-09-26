<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\User;
use App\Models\Event;
use App\Models\Client;
use App\Jobs\ExportAttendanceData;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Event $pastEvent;
    protected Event $upcomingEvent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->pastEvent = Event::factory()->create([
            'event_date' => now()->subDays(7),
            'status' => 'completed',
            'attendance_updated' => true,
            'attendance_updated_at' => now()->subDays(6),
        ]);

        $this->upcomingEvent = Event::factory()->create([
            'event_date' => now()->addDays(7),
            'status' => 'active',
            'attendance_updated' => false,
        ]);

        // Create test participants
        Client::factory()->count(10)->create([
            'event_id' => $this->pastEvent->id,
            'attendance_status' => 'attended',
        ]);

        Client::factory()->count(5)->create([
            'event_id' => $this->pastEvent->id,
            'attendance_status' => 'did_not_attend',
        ]);
    }

    public function test_attendance_history_endpoint_requires_authentication()
    {
        $response = $this->getJson('/api/attendance/history');

        $response->assertUnauthorized();
    }

    public function test_attendance_history_endpoint_returns_paginated_results()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/history');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'event_id',
                        'event_name',
                        'event_date',
                        'total_participants',
                        'attended_count',
                        'did_not_attend_count',
                        'attendance_rate',
                    ]
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_attendance_history_endpoint_filters_by_date_range()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/history?' . http_build_query([
                'start_date' => now()->subDays(10)->format('Y-m-d'),
                'end_date' => now()->subDays(5)->format('Y-m-d'),
            ]));

        $response->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_attendance_history_endpoint_filters_by_search()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/history?search=' . urlencode($this->pastEvent->name));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event_name', $this->pastEvent->name);
    }

    public function test_attendance_analytics_endpoint_requires_authentication()
    {
        $response = $this->getJson('/api/attendance/analytics');

        $response->assertUnauthorized();
    }

    public function test_attendance_analytics_endpoint_returns_metrics()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/analytics');

        $response->assertOk()
            ->assertJsonStructure([
                'overall_metrics' => [
                    'total_events',
                    'total_participants',
                    'total_attended',
                    'average_attendance_rate',
                ],
                'monthly_trends' => [
                    '*' => [
                        'month',
                        'total_events',
                        'average_attendance_rate',
                    ]
                ],
                'top_events' => [
                    '*' => [
                        'event_name',
                        'event_date',
                        'attendance_rate',
                    ]
                ],
            ]);
    }

    public function test_attendance_analytics_endpoint_respects_date_filters()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/analytics?' . http_build_query([
                'start_date' => now()->subDays(30)->format('Y-m-d'),
                'end_date' => now()->format('Y-m-d'),
            ]));

        $response->assertOk()
            ->assertJsonPath('overall_metrics.total_events', 1);
    }

    public function test_participant_history_endpoint_requires_authentication()
    {
        $response = $this->getJson('/api/attendance/participants/' . $this->pastEvent->id);

        $response->assertUnauthorized();
    }

    public function test_participant_history_endpoint_returns_event_participants()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/participants/' . $this->pastEvent->id);

        $response->assertOk()
            ->assertJsonStructure([
                'event' => [
                    'id',
                    'name',
                    'event_date',
                ],
                'participants' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
                        'attendance_status',
                        'registration_date',
                    ]
                ],
                'statistics' => [
                    'total',
                    'attended',
                    'did_not_attend',
                    'attendance_rate',
                ],
            ])
            ->assertJsonPath('statistics.total', 15)
            ->assertJsonPath('statistics.attended', 10);
    }

    public function test_participant_history_endpoint_filters_by_attendance_status()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/participants/' . $this->pastEvent->id . '?status=attended');

        $response->assertOk()
            ->assertJsonCount(10, 'participants');
    }

    public function test_export_api_requires_authentication()
    {
        $response = $this->postJson('/api/attendance/export');

        $response->assertUnauthorized();
    }

    public function test_export_api_queues_job_and_returns_job_id()
    {
        Queue::fake();

        $response = $this->actingAs($this->user)
            ->postJson('/api/attendance/export', [
                'format' => 'csv',
                'type' => 'history',
                'start_date' => now()->subDays(30)->format('Y-m-d'),
                'end_date' => now()->format('Y-m-d'),
            ]);

        $response->assertAccepted()
            ->assertJsonStructure([
                'job_id',
                'message',
                'status_url',
            ]);

        Queue::assertPushed(ExportAttendanceData::class);
    }

    public function test_export_api_validates_required_fields()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/attendance/export', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['format', 'type']);

        // Test conditional validation for start_date and end_date when type is 'history'
        $response = $this->actingAs($this->user)
            ->postJson('/api/attendance/export', [
                'format' => 'csv',
                'type' => 'history',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'end_date']);
    }

    public function test_export_status_endpoint_returns_job_status()
    {
        Cache::put('export_test123', [
            'status' => 'completed',
            'filename' => 'exports/test.csv',
            'download_url' => '/api/attendance/export/download?file=exports/test.csv',
        ], 300);

        $response = $this->actingAs($this->user)
            ->getJson('/api/attendance/export/status/export_test123');

        $response->assertOk()
            ->assertJson([
                'status' => 'completed',
                'filename' => 'exports/test.csv',
            ]);
    }

    public function test_api_endpoints_are_rate_limited()
    {
        // Make multiple requests to trigger rate limiting
        for ($i = 0; $i < 65; $i++) {
            $response = $this->actingAs($this->user)
                ->getJson('/api/attendance/history');
        }

        // The 61st request should be rate limited (assuming 60 per minute limit)
        $response->assertStatus(429)
            ->assertHeader('Retry-After');
    }
}