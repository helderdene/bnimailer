<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Models\Event;
use App\Models\Client;
use App\Models\User;
use App\Services\AttendanceReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class AttendanceReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceReportService $service;
    protected Event $event;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AttendanceReportService();
        $this->user = User::factory()->create();
        $this->event = Event::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Test Event',
            'event_date' => Carbon::now()->addDays(7),
            'description' => 'Test event description',
        ]);
    }

    public function test_can_get_event_statistics()
    {
        // Create test clients with different attendance statuses
        $attendedClients = Client::factory()->count(5)->create(['user_id' => $this->user->id]);
        $notAttendedClients = Client::factory()->count(3)->create(['user_id' => $this->user->id]);
        $pendingClients = Client::factory()->count(2)->create(['user_id' => $this->user->id]);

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

        foreach ($pendingClients as $client) {
            $this->event->clients()->attach($client->id, [
                'registered_at' => now(),
                'attended' => null,
            ]);
        }

        $stats = $this->service->getEventStatistics($this->event);

        $this->assertEquals(10, $stats['total_registered']);
        $this->assertEquals(5, $stats['total_attended']);
        $this->assertEquals(3, $stats['total_not_attended']);
        $this->assertEquals(2, $stats['pending_attendance']);
        $this->assertEquals(50, $stats['attendance_rate']);
    }

    public function test_can_get_event_summary_data()
    {
        $summary = $this->service->getEventSummary($this->event);

        $this->assertArrayHasKey('event_name', $summary);
        $this->assertArrayHasKey('event_date', $summary);
        $this->assertArrayHasKey('event_time', $summary);
        $this->assertArrayHasKey('description', $summary);
        $this->assertEquals('Test Event', $summary['event_name']);
        $this->assertEquals('Test event description', $summary['description']);
    }

    public function test_can_get_participants_data()
    {
        $clients = Client::factory()->count(3)->create([
            'user_id' => $this->user->id,
        ]);

        foreach ($clients as $index => $client) {
            $this->event->clients()->attach($client->id, [
                'registered_at' => now()->subDays($index),
                'attended' => $index === 0 ? true : ($index === 1 ? false : null),
            ]);
        }

        $participants = $this->service->getParticipantsData($this->event);

        $this->assertCount(3, $participants);

        // Check first participant
        $firstParticipant = $participants->first();
        $this->assertArrayHasKey('name', $firstParticipant);
        $this->assertArrayHasKey('email', $firstParticipant);
        $this->assertArrayHasKey('phone', $firstParticipant);
        $this->assertArrayHasKey('registration_date', $firstParticipant);
        $this->assertArrayHasKey('attendance_status', $firstParticipant);
        $this->assertEquals('Attended', $firstParticipant['attendance_status']);
    }

    public function test_attendance_status_formatting()
    {
        $this->assertEquals('Attended', $this->service->formatAttendanceStatus(true));
        $this->assertEquals('Did Not Attend', $this->service->formatAttendanceStatus(false));
        $this->assertEquals('Pending', $this->service->formatAttendanceStatus(null));
    }

    public function test_handles_event_with_no_participants()
    {
        $stats = $this->service->getEventStatistics($this->event);

        $this->assertEquals(0, $stats['total_registered']);
        $this->assertEquals(0, $stats['total_attended']);
        $this->assertEquals(0, $stats['total_not_attended']);
        $this->assertEquals(0, $stats['pending_attendance']);
        $this->assertEquals(0, $stats['attendance_rate']);
    }

    public function test_calculates_correct_attendance_rate()
    {
        // Create 8 attended and 2 not attended (80% attendance rate)
        $attendedClients = Client::factory()->count(8)->create(['user_id' => $this->user->id]);
        $notAttendedClients = Client::factory()->count(2)->create(['user_id' => $this->user->id]);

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

        $stats = $this->service->getEventStatistics($this->event);

        $this->assertEquals(80, $stats['attendance_rate']);
    }

    public function test_formats_report_data_correctly()
    {
        $client = Client::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '123-456-7890',
        ]);

        $this->event->clients()->attach($client->id, [
            'registered_at' => Carbon::now(),
            'attended' => true,
        ]);

        $reportData = $this->service->getReportData($this->event);

        $this->assertArrayHasKey('summary', $reportData);
        $this->assertArrayHasKey('statistics', $reportData);
        $this->assertArrayHasKey('participants', $reportData);

        $this->assertEquals('Test Event', $reportData['summary']['event_name']);
        $this->assertEquals(1, $reportData['statistics']['total_registered']);
        $this->assertEquals(1, $reportData['statistics']['total_attended']);
        $this->assertCount(1, $reportData['participants']);
    }
}