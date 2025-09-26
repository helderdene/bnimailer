<?php

namespace Tests\Feature\Attendance;

use App\Jobs\ExportAttendanceData;
use App\Models\Client;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    Storage::fake('local');
    Queue::fake();

    // Create test events with attendance data
    $this->createExportTestData();
});

function createExportTestData()
{
    $events = Event::factory()->count(5)->create([
        'status' => 'completed',
        'event_date' => now()->subDays(rand(1, 30)),
    ]);

    foreach ($events as $event) {
        Client::factory()->count(10)->create([
            'event_id' => $event->id,
            'attendance_status' => 'attended',
        ]);

        Client::factory()->count(5)->create([
            'event_id' => $event->id,
            'attendance_status' => 'did_not_attend',
        ]);
    }
}

test('can export attendance history as CSV', function () {
    $response = $this->get('/api/attendance/export?format=csv');

    $response->assertOk()
        ->assertJson(['status' => 'processing']);

    Queue::assertPushed(ExportAttendanceData::class, function ($job) {
        return $job->format === 'csv';
    });
});

test('can export attendance history as PDF', function () {
    $response = $this->get('/api/attendance/export?format=pdf');

    $response->assertOk()
        ->assertJson(['status' => 'processing']);

    Queue::assertPushed(ExportAttendanceData::class, function ($job) {
        return $job->format === 'pdf';
    });
});

test('CSV export contains correct headers', function () {
    $response = $this->get('/attendance/export/csv?sync=true'); // Sync mode for testing

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader('Content-Disposition', 'attachment; filename=attendance_history_' . now()->format('Y-m-d') . '.csv');

    $content = $response->getContent();
    expect($content)->toContain('Event Name,Event Date,Total Participants,Attended,Did Not Attend,Attendance Rate');
});

test('CSV export contains correct data', function () {
    $event = Event::first();

    $response = $this->get('/attendance/export/csv?sync=true');

    $content = $response->getContent();
    expect($content)->toContain($event->name)
        ->toContain($event->event_date->format('Y-m-d'));
});

test('PDF export generates valid document', function () {
    $response = $this->get('/attendance/export/pdf?sync=true');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // Check PDF starts with correct header
    $content = $response->getContent();
    expect(substr($content, 0, 4))->toBe('%PDF');
});

test('can filter exported data by date range', function () {
    $startDate = now()->subDays(10)->format('Y-m-d');
    $endDate = now()->format('Y-m-d');

    $response = $this->get("/api/attendance/export?format=csv&start_date={$startDate}&end_date={$endDate}");

    $response->assertOk();

    Queue::assertPushed(ExportAttendanceData::class, function ($job) use ($startDate, $endDate) {
        return $job->startDate === $startDate && $job->endDate === $endDate;
    });
});

test('can export analytics data as CSV', function () {
    $response = $this->get('/api/attendance/analytics/export?format=csv');

    $response->assertOk()
        ->assertJson(['status' => 'processing']);

    Queue::assertPushed(ExportAttendanceData::class, function ($job) {
        return $job->type === 'analytics' && $job->format === 'csv';
    });
});

test('export job creates file in storage', function () {
    $job = new ExportAttendanceData($this->user, 'csv', 'history');
    $job->handle();

    Storage::disk('local')->assertExists('exports/attendance_history_' . now()->format('Y-m-d') . '_*.csv');
});

test('export job sends notification on completion', function () {
    $job = new ExportAttendanceData($this->user, 'csv', 'history');
    $job->handle();

    // Assert notification was sent (implement based on your notification system)
    expect($this->user->notifications->count())->toBe(1);
});

test('handles large dataset export with streaming', function () {
    // Create large dataset
    Event::factory()->count(100)->create(['status' => 'completed'])->each(function ($event) {
        Client::factory()->count(50)->create(['event_id' => $event->id]);
    });

    $response = $this->get('/attendance/export/csv?stream=true');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    // Check response is streamed
    expect($response->baseResponse)->toBeInstanceOf(\Symfony\Component\HttpFoundation\StreamedResponse::class);
});

test('export includes participant details when requested', function () {
    $response = $this->get('/attendance/export/csv?include_participants=true&sync=true');

    $response->assertOk();

    $content = $response->getContent();
    expect($content)->toContain('Participant Name')
        ->toContain('Participant Email')
        ->toContain('Registration Date');
});

test('validates export format parameter', function () {
    $response = $this->get('/api/attendance/export?format=invalid');

    $response->assertStatus(422)
        ->assertJson(['errors' => ['format' => ['The selected format is invalid.']]]);
});

test('requires authentication for export', function () {
    $this->post('/logout');

    $response = $this->get('/api/attendance/export?format=csv');
    $response->assertRedirect('/login');
});

test('can download completed export file', function () {
    // Simulate completed export
    $filename = 'exports/attendance_history_test.csv';
    Storage::disk('local')->put($filename, 'test,data');

    $response = $this->get('/attendance/export/download?file=' . $filename);

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertSee('test,data');
});

test('prevents downloading non-existent files', function () {
    $response = $this->get('/attendance/export/download?file=non_existent.csv');

    $response->assertNotFound();
});

test('cleans up old export files', function () {
    // Create old export file
    $oldFile = 'exports/old_export_' . now()->subDays(2)->format('Y-m-d') . '.csv';
    Storage::disk('local')->put($oldFile, 'old data');

    // Create recent export file
    $recentFile = 'exports/recent_export_' . now()->format('Y-m-d') . '.csv';
    Storage::disk('local')->put($recentFile, 'recent data');

    // Run cleanup command
    $this->artisan('exports:cleanup')->assertExitCode(0);

    Storage::disk('local')->assertMissing($oldFile);
    Storage::disk('local')->assertExists($recentFile);
});

test('export respects user permissions', function () {
    // Create user without export permission
    $limitedUser = User::factory()->create();
    $this->actingAs($limitedUser);

    // Assuming you have a permission system
    $response = $this->get('/api/attendance/export?format=csv');

    // Update based on your permission implementation
    $response->assertForbidden();
});

test('can export filtered participant list', function () {
    $event = Event::first();

    $response = $this->get("/attendance/export/participants/{$event->id}?format=csv&sync=true");

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $content = $response->getContent();
    $clients = $event->clients;
    expect($content)->toContain($clients->first()->name)
        ->toContain($clients->first()->email);
});

test('handles export errors gracefully', function () {
    // Force an error by mocking the export service
    $this->mock(\App\Services\AttendanceExportService::class, function ($mock) {
        $mock->shouldReceive('exportToCsv')
            ->andThrow(new \Exception('Export failed'));
    });

    $response = $this->get('/attendance/export/csv?sync=true');

    $response->assertStatus(500)
        ->assertJson(['error' => 'Export failed']);
});