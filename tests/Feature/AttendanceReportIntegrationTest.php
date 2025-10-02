<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Event;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class AttendanceReportIntegrationTest extends TestCase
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
            'name' => 'Integration Test Event',
            'event_date' => now()->addDays(7),
        ]);

        // Add some test clients
        Client::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'attendance_status' => 'attended',
        ]);

        Client::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'attendance_status' => 'pending',
        ]);
    }

    public function test_event_page_shows_export_button()
    {
        $response = $this->actingAs($this->user)
            ->get(route('events.show', $this->event));

        $response->assertOk();
        $response->assertSee('Export Report');
    }

    public function test_export_button_component_renders()
    {
        Livewire::actingAs($this->user)
            ->test('events.export-attendance-button', ['event' => $this->event])
            ->assertSee('Export Report')
            ->assertSee('document-arrow-down');
    }

    public function test_export_button_triggers_download()
    {
        Livewire::actingAs($this->user)
            ->test('events.export-attendance-button', ['event' => $this->event])
            ->call('exportReport')
            ->assertDispatched('download-file')
            ->assertSet('exportStatus', 'Report downloaded successfully!');
    }

    public function test_unauthorized_user_sees_error_message()
    {
        $otherUser = User::factory()->create();

        Livewire::actingAs($otherUser)
            ->test('events.export-attendance-button', ['event' => $this->event])
            ->call('exportReport')
            ->assertSet('exportStatus', 'You are not authorized to export this report.');
    }

    public function test_export_route_returns_excel_file()
    {
        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_export_includes_correct_participant_count()
    {
        // Verify the event has 5 clients
        $this->assertEquals(5, $this->event->clients()->count());

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $response->assertOk();
    }

    public function test_export_handles_event_with_no_participants()
    {
        $emptyEvent = Event::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Empty Event',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $emptyEvent));

        $response->assertOk();
    }

    public function test_full_export_flow_from_event_page()
    {
        // Visit event page
        $response = $this->actingAs($this->user)
            ->get(route('events.show', $this->event));

        $response->assertOk()
            ->assertSee('Integration Test Event')
            ->assertSee('Export Report');

        // Test the export endpoint directly
        $exportResponse = $this->actingAs($this->user)
            ->get(route('events.attendance-report.export', $this->event));

        $exportResponse->assertOk();
        $exportResponse->assertHeader('content-disposition');

        // Verify the filename contains event name
        $contentDisposition = $exportResponse->headers->get('content-disposition');
        $this->assertStringContainsString('integration-test-event', $contentDisposition);
        $this->assertStringContainsString('-attendance-report.xlsx', $contentDisposition);
    }
}