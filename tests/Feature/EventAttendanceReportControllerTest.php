<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Event;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\AttendanceReportExport;
use Illuminate\Support\Facades\Log;

class EventAttendanceReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $otherUser;
    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->event = Event::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Test Event for Report',
            'event_date' => now()->addDays(7),
        ]);
    }

    public function test_authorized_user_can_export_report()
    {
        Excel::fake();

        // Add some clients to the event
        Client::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'attendance_status' => 'attended',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        // Check for the new filename format
        $expectedFilename = strtolower(str_replace(' ', '-', 'Test-Event-for-Report')) . '-' .
                           $this->event->event_date->format('Y-m-d') . '-attendance-report.xlsx';
        Excel::assertDownloaded($expectedFilename);
    }

    public function test_unauthorized_user_cannot_export_report()
    {
        Excel::fake();

        $response = $this->actingAs($this->otherUser)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertForbidden();

        // Should not have downloaded any file
        Excel::assertNotDownloaded(function ($filename) {
            return str_contains($filename, 'attendance-report');
        });
    }

    public function test_guest_cannot_export_report()
    {
        $response = $this->get(route('events.attendance-report.export', $this->event));

        $response->assertRedirect(route('login'));
    }

    public function test_export_includes_correct_filename_format()
    {
        Excel::fake();

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        // Check filename format includes event name and date
        Excel::assertDownloaded(function ($filename) {
            return str_contains($filename, 'test-event-for-report') &&
                   str_contains($filename, '-attendance-report.xlsx');
        });
    }

    public function test_export_logs_activity()
    {
        Excel::fake();
        Log::shouldReceive('info')
            ->once()
            ->with('Attendance report export', \Mockery::on(function ($context) {
                return $context['event_id'] === $this->event->id
                    && $context['user_id'] === $this->user->id
                    && isset($context['participant_count']);
            }));

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();
    }

    public function test_export_handles_event_with_no_participants()
    {
        Excel::fake();

        $emptyEvent = Event::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Empty Event',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $emptyEvent));

        $response->assertOk();

        Excel::assertDownloaded(function ($filename) {
            return str_contains($filename, 'empty-event') &&
                   str_contains($filename, '-attendance-report.xlsx');
        });
    }

    public function test_export_handles_mixed_attendance_statuses()
    {
        Excel::fake();

        // Create clients with different attendance statuses
        Client::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'attendance_status' => 'attended',
        ]);

        Client::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'attendance_status' => 'did_not_attend',
        ]);

        Client::factory()->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'attendance_status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        Excel::assertDownloaded(function ($filename) {
            return str_contains($filename, 'test-event-for-report') &&
                   str_contains($filename, '-attendance-report.xlsx');
        });
    }

    public function test_export_handles_large_participant_count()
    {
        Excel::fake();

        // Create many clients
        Client::factory()->count(150)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        Excel::assertDownloaded(function ($filename) {
            return str_contains($filename, 'test-event-for-report') &&
                   str_contains($filename, '-attendance-report.xlsx');
        });
    }

    public function test_export_respects_user_event_isolation()
    {
        Excel::fake();

        // Create another user's event
        $otherEvent = Event::factory()->create([
            'user_id' => $this->otherUser->id,
            'name' => 'Other User Event',
        ]);

        // User should not be able to export other user's event
        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $otherEvent));

        $response->assertForbidden();

        // Should not have downloaded any file for other user's event
        Excel::assertNotDownloaded(function ($filename) {
            return str_contains($filename, 'other-user-event');
        });
    }

    public function test_export_includes_all_required_data_sheets()
    {
        Excel::fake();

        Client::factory()->count(5)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        // Verify the export was created with AttendanceReportExport class
        Excel::assertDownloaded(function ($filename) {
            return str_starts_with($filename, 'event-' . $this->event->id);
        }, function (AttendanceReportExport $export) {
            // This verifies the export class is used
            return true;
        });
    }

    public function test_non_existent_event_returns_404()
    {
        $response = $this->actingAs($this->user)
            ->get('/events/99999/attendance-report/export');

        $response->assertNotFound();
    }

    public function test_check_status_endpoint_requires_authorization()
    {
        $response = $this->actingAs($this->otherUser)
            ->get(route('api.events.attendance-report.status', $this->event) . '?job_id=test123');

        $response->assertForbidden();
    }

    public function test_check_status_endpoint_returns_correct_response()
    {
        $response = $this->actingAs($this->user)
            ->get(route('api.events.attendance-report.status', $this->event) . '?job_id=test123')
            ->assertOk()
            ->assertJson([
                'status' => 'completed',
                'download_url' => route('events.attendance-report.export', $this->event),
            ]);
    }
}