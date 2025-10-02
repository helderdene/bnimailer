<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Event;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->event = Event::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Test Event',
            'event_date' => now()->addDays(7),
        ]);
    }

    public function test_user_can_export_attendance_report_for_their_own_event()
    {
        Excel::fake();

        $clients = Client::factory()->count(5)->create([
            'user_id' => $this->user->id,
        ]);

        // Register clients for the event
        foreach ($clients as $client) {
            $this->event->clients()->attach($client->id, [
                'registered_at' => now(),
                'attended' => rand(0, 1),
            ]);
        }

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        Excel::assertDownloaded('event-' . $this->event->id . '-attendance-report-*.xlsx', function ($export) {
            // Verify export contains correct data
            return $export->collection()->count() > 0;
        });
    }

    public function test_user_cannot_export_attendance_report_for_another_users_event()
    {
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertForbidden();
    }

    public function test_guest_cannot_export_attendance_report()
    {
        $response = $this->get(route('events.attendance-report.export', $this->event));

        $response->assertRedirect('/login');
    }

    public function test_export_includes_event_summary_data()
    {
        Excel::fake();

        // Setup test data
        $attendedCount = 3;
        $notAttendedCount = 2;

        $attendedClients = Client::factory()->count($attendedCount)->create([
            'user_id' => $this->user->id,
        ]);
        $notAttendedClients = Client::factory()->count($notAttendedCount)->create([
            'user_id' => $this->user->id,
        ]);

        foreach ($attendedClients as $client) {
            $this->event->clients()->attach($client->id, [
                'registered_at' => now(),
                'attended' => true,
            ]);
        }

        foreach ($notAttendedClients as $client) {
            $this->event->clients()->attach($client->id, [
                'registered_at' => now(),
                'attended' => false,
            ]);
        }

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        Excel::assertDownloaded('event-' . $this->event->id . '-attendance-report-*.xlsx', function ($export) use ($attendedCount, $notAttendedCount) {
            $data = $export->collection();

            // Verify summary statistics exist
            $this->assertEquals($attendedCount + $notAttendedCount, $data->count());

            return true;
        });
    }

    public function test_export_includes_participant_details_with_attendance_status()
    {
        Excel::fake();

        $client = Client::factory()->create([
            'user_id' => $this->user->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '123-456-7890',
        ]);

        $this->event->clients()->attach($client->id, [
            'registered_at' => now(),
            'attended' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        Excel::assertDownloaded('event-' . $this->event->id . '-attendance-report-*.xlsx', function ($export) {
            $data = $export->collection()->first();

            // Verify participant data is included
            $this->assertNotNull($data);

            return true;
        });
    }

    public function test_export_handles_events_with_no_participants()
    {
        Excel::fake();

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        Excel::assertDownloaded('event-' . $this->event->id . '-attendance-report-*.xlsx');
    }

    public function test_export_filename_includes_event_id_and_timestamp()
    {
        Excel::fake();

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();

        // Verify filename pattern
        Excel::assertDownloaded(function ($filename) {
            return preg_match('/event-\d+-attendance-report-\d+\.xlsx/', $filename);
        });
    }
}