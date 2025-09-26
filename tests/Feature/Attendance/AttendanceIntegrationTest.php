<?php

namespace Tests\Feature\Attendance;

use Tests\TestCase;
use App\Models\Event;
use App\Models\Client;
use App\Models\User;
use App\Services\AttendanceAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class AttendanceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->event = Event::factory()->create([
            'event_date' => now()->subDays(1),
            'status' => 'completed',
            'attendance_updated' => false,
        ]);

        // Create test participants
        Client::factory()->count(20)->create([
            'event_id' => $this->event->id,
            'attendance_status' => 'pending',
        ]);
    }

    public function test_attendance_marking_updates_analytics_views()
    {
        // Get participants for this event
        $clients = $this->event->clients;
        $attendeeIds = $clients->take(15)->pluck('id')->toArray();

        // Mark attendance via API
        $response = $this->postJson("/api/events/{$this->event->id}/record-attendance", [
            'attendees' => $attendeeIds,
        ]);

        $response->assertOk();

        // Verify attendance was marked
        $this->event->refresh();
        $this->assertTrue($this->event->attendance_updated);

        // Check attendance statistics view
        $stats = DB::table('attendance_statistics')
            ->where('event_id', $this->event->id)
            ->first();

        $this->assertNotNull($stats);
        $this->assertEquals(20, $stats->total_participants);
        $this->assertEquals(15, $stats->attended_count);
        $this->assertEquals(5, $stats->did_not_attend_count);
        $this->assertEquals(75.0, $stats->attendance_rate);
    }

    public function test_attendance_history_reflects_marked_attendance()
    {
        // Mark attendance
        $attendeeIds = $this->event->clients->take(10)->pluck('id')->toArray();

        $this->postJson("/api/events/{$this->event->id}/record-attendance", [
            'attendees' => $attendeeIds,
        ]);

        // Access attendance history page
        $response = $this->get('/attendance/history');

        $response->assertOk();
        $response->assertSee($this->event->name);
        $response->assertSee('50%'); // 10 out of 20 attended
    }

    public function test_analytics_updates_after_attendance_marking()
    {
        $analyticsService = app(AttendanceAnalyticsService::class);

        // Get analytics before marking attendance
        $beforeMetrics = $analyticsService->getOverallMetrics(
            now()->subMonth()->format('Y-m-d'),
            now()->format('Y-m-d')
        );

        // Mark attendance
        $attendeeIds = $this->event->clients->take(18)->pluck('id')->toArray();

        $this->postJson("/api/events/{$this->event->id}/record-attendance", [
            'attendees' => $attendeeIds,
        ]);

        // Clear cache to get fresh data
        cache()->flush();

        // Get analytics after marking attendance
        $afterMetrics = $analyticsService->getOverallMetrics(
            now()->subMonth()->format('Y-m-d'),
            now()->format('Y-m-d')
        );

        $this->assertEquals($beforeMetrics['total_events'] + 1, $afterMetrics['total_events']);
        $this->assertEquals(18, $afterMetrics['total_attended']);
        $this->assertEquals(90.0, $afterMetrics['average_attendance_rate']);
    }

    public function test_participant_history_shows_attendance_status()
    {
        $client = $this->event->clients->first();

        // Mark attendance with this client attending
        $this->postJson("/api/events/{$this->event->id}/record-attendance", [
            'attendees' => [$client->id],
        ]);

        // Get participant history via API
        $response = $this->getJson("/api/attendance/participant/{$client->id}/history");

        $response->assertOk();
        $response->assertJsonPath('data.0.attendance_status', 'attended');
        $response->assertJsonPath('data.0.event_id', $this->event->id);
    }

    public function test_export_includes_newly_marked_attendance()
    {
        // Mark attendance
        $attendeeIds = $this->event->clients->take(12)->pluck('id')->toArray();

        $this->postJson("/api/events/{$this->event->id}/record-attendance", [
            'attendees' => $attendeeIds,
        ]);

        // Export CSV
        $response = $this->get('/attendance/export/csv?' . http_build_query([
            'start_date' => now()->subWeek()->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
        ]));

        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringContainsString($this->event->name, $content);
        $this->assertStringContainsString('12', $content); // Attended count
        $this->assertStringContainsString('8', $content);  // Did not attend count
        $this->assertStringContainsString('60', $content); // Attendance rate
    }

    public function test_monthly_trends_update_with_new_attendance()
    {
        // Create events for current month
        $events = Event::factory()->count(3)->create([
            'event_date' => now()->startOfMonth()->addDays(rand(1, 20)),
            'status' => 'completed',
            'attendance_updated' => false,
        ]);

        foreach ($events as $event) {
            $clients = Client::factory()->count(10)->create([
                'event_id' => $event->id,
                'attendance_status' => 'pending',
            ]);

            // Mark attendance for each event
            $attendeeIds = $clients->take(rand(6, 9))->pluck('id')->toArray();

            $this->postJson("/api/events/{$event->id}/record-attendance", [
                'attendees' => $attendeeIds,
            ]);
        }

        // Check monthly trends
        $trends = DB::table('monthly_attendance_trends')
            ->where('month', now()->format('Y-m'))
            ->first();

        $this->assertNotNull($trends);
        $this->assertGreaterThanOrEqual(3, $trends->total_events);
        $this->assertGreaterThan(60, $trends->avg_attendance_rate);
    }

    public function test_attendance_cannot_be_marked_twice()
    {
        $attendeeIds = $this->event->clients->take(10)->pluck('id')->toArray();

        // First marking should succeed
        $response = $this->postJson("/api/events/{$this->event->id}/record-attendance", [
            'attendees' => $attendeeIds,
        ]);
        $response->assertOk();

        // Second marking should fail
        $response = $this->postJson("/api/events/{$this->event->id}/record-attendance", [
            'attendees' => $attendeeIds,
        ]);
        $response->assertStatus(409)
            ->assertJson(['message' => 'Attendance already recorded']);
    }

    public function test_participant_engagement_view_updates()
    {
        // Create multiple events for same participants
        $email = 'test@example.com';
        $events = Event::factory()->count(5)->create([
            'status' => 'completed',
            'attendance_updated' => false,
        ]);

        foreach ($events as $event) {
            $client = Client::factory()->create([
                'event_id' => $event->id,
                'email' => $email,
                'name' => 'Test User',
                'attendance_status' => 'pending',
            ]);

            // Mark attendance (attend 4 out of 5 events)
            if ($event->id !== $events->last()->id) {
                $this->postJson("/api/events/{$event->id}/record-attendance", [
                    'attendees' => [$client->id],
                ]);
            } else {
                $this->postJson("/api/events/{$event->id}/record-attendance", [
                    'attendees' => [],
                ]);
            }
        }

        // Check participant engagement view
        $engagement = DB::table('participant_engagement')
            ->where('email', $email)
            ->first();

        $this->assertNotNull($engagement);
        $this->assertEquals(5, $engagement->events_registered);
        $this->assertEquals(4, $engagement->events_attended);
        $this->assertEquals(1, $engagement->events_missed);
        $this->assertEquals(80.0, $engagement->personal_attendance_rate);
    }
}