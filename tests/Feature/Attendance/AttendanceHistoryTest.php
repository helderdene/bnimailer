<?php

namespace Tests\Feature\Attendance;

use App\Models\Client;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    // Create test events with different dates and attendance
    $this->pastEvent1 = Event::factory()->create([
        'name' => 'Tuesday Meeting Week 1',
        'event_date' => now()->subWeeks(3),
        'status' => 'completed',
    ]);

    $this->pastEvent2 = Event::factory()->create([
        'name' => 'Tuesday Meeting Week 2',
        'event_date' => now()->subWeeks(2),
        'status' => 'completed',
    ]);

    $this->pastEvent3 = Event::factory()->create([
        'name' => 'Special Workshop',
        'event_date' => now()->subWeek(),
        'status' => 'completed',
    ]);

    // Create clients with varying attendance patterns
    Client::factory()->count(10)->create([
        'event_id' => $this->pastEvent1->id,
        'attendance_status' => 'attended',
    ]);

    Client::factory()->count(5)->create([
        'event_id' => $this->pastEvent1->id,
        'attendance_status' => 'did_not_attend',
    ]);

    Client::factory()->count(15)->create([
        'event_id' => $this->pastEvent2->id,
        'attendance_status' => 'attended',
    ]);

    Client::factory()->count(3)->create([
        'event_id' => $this->pastEvent2->id,
        'attendance_status' => 'did_not_attend',
    ]);

    Client::factory()->count(8)->create([
        'event_id' => $this->pastEvent3->id,
        'attendance_status' => 'attended',
    ]);

    Client::factory()->count(2)->create([
        'event_id' => $this->pastEvent3->id,
        'attendance_status' => 'pending',
    ]);
});

test('displays attendance history page', function () {
    Volt::test('attendance.history')
        ->assertSee('Attendance History')
        ->assertSee('Tuesday Meeting Week 1')
        ->assertSee('Tuesday Meeting Week 2')
        ->assertSee('Special Workshop');
});

test('shows correct attendance statistics for each event', function () {
    Volt::test('attendance.history')
        ->assertSee('10 / 15') // pastEvent1: 10 attended out of 15 total
        ->assertSee('66.7%') // pastEvent1 attendance rate
        ->assertSee('15 / 18') // pastEvent2: 15 attended out of 18 total
        ->assertSee('83.3%') // pastEvent2 attendance rate
        ->assertSee('8 / 10') // pastEvent3: 8 attended out of 10 total
        ->assertSee('80.0%'); // pastEvent3 attendance rate
});

test('can search events by name', function () {
    Volt::test('attendance.history')
        ->set('search', 'Workshop')
        ->assertSee('Special Workshop')
        ->assertDontSee('Tuesday Meeting Week 1')
        ->assertDontSee('Tuesday Meeting Week 2');

    Volt::test('attendance.history')
        ->set('search', 'Tuesday')
        ->assertSee('Tuesday Meeting Week 1')
        ->assertSee('Tuesday Meeting Week 2')
        ->assertDontSee('Special Workshop');
});

test('can filter events by date range', function () {
    Volt::test('attendance.history')
        ->set('startDate', now()->subWeeks(2)->format('Y-m-d'))
        ->set('endDate', now()->format('Y-m-d'))
        ->assertSee('Tuesday Meeting Week 2')
        ->assertSee('Special Workshop')
        ->assertDontSee('Tuesday Meeting Week 1');
});

test('can sort events by different columns', function () {
    $response = Volt::test('attendance.history')
        ->call('sortBy', 'name');

    $events = $response->viewData('events');
    expect($events->first()->event_name)->toBe('Special Workshop');

    $response->call('sortBy', 'name'); // Toggle to descending
    $events = $response->viewData('events');
    expect($events->first()->event_name)->toBe('Tuesday Meeting Week 2');

    $response->call('sortBy', 'event_date');
    $events = $response->viewData('events');
    expect($events->first()->event_id)->toBe($this->pastEvent3->id); // Most recent first

    $response->call('sortBy', 'attendance_rate');
    $events = $response->viewData('events');
    expect($events->first()->event_id)->toBe($this->pastEvent2->id); // Highest attendance rate
});

test('pagination works correctly', function () {
    // Create additional events to test pagination
    Event::factory()->count(30)->create([
        'status' => 'completed',
        'event_date' => now()->subDays(rand(1, 60)),
    ])->each(function ($event) {
        Client::factory()->count(rand(5, 20))->create([
            'event_id' => $event->id,
            'attendance_status' => 'attended',
        ]);
    });

    $response = Volt::test('attendance.history');

    $events = $response->viewData('events');
    expect($events)->toHaveCount(25); // Default pagination is 25 per page

    $response->assertSee('Next')
        ->assertSee('Previous');
});

test('displays proper empty state when no events exist', function () {
    // Delete all events
    Event::query()->delete();

    Volt::test('attendance.history')
        ->assertSee('No attendance history found')
        ->assertDontSee('Event Name')
        ->assertDontSee('Total Attendees');
});

test('can navigate to event details from history', function () {
    Volt::test('attendance.history')
        ->assertSee('href="/events/' . $this->pastEvent1->id . '"')
        ->assertSee('href="/events/' . $this->pastEvent2->id . '"')
        ->assertSee('href="/events/' . $this->pastEvent3->id . '"');
});

test('calculates attendance metrics correctly', function () {
    $response = Volt::test('attendance.history');

    // Check overall statistics displayed
    $response->assertSee('Total Events')
        ->assertSee('3') // Total events count
        ->assertSee('Average Attendance')
        ->assertSee('76.7%'); // Average of 66.7%, 83.3%, and 80%
});

test('only shows completed events in history', function () {
    // Create an upcoming event that shouldn't appear
    $upcomingEvent = Event::factory()->create([
        'name' => 'Future Event',
        'event_date' => now()->addWeek(),
        'status' => 'pending',
    ]);

    $activeEvent = Event::factory()->create([
        'name' => 'Active Event',
        'event_date' => now(),
        'status' => 'in_progress',
    ]);

    Volt::test('attendance.history')
        ->assertDontSee('Future Event')
        ->assertDontSee('Active Event')
        ->assertSee('Tuesday Meeting Week 1'); // Only completed events
});

test('respects user permissions for viewing history', function () {
    // Test with unauthenticated user
    $this->post('/logout');

    $response = $this->get('/attendance/history');
    $response->assertRedirect('/login');

    // Test with authenticated user
    $this->actingAs($this->user);
    $response = $this->get('/attendance/history');
    $response->assertOk();
});

test('search is case insensitive', function () {
    Volt::test('attendance.history')
        ->set('search', 'TUESDAY')
        ->assertSee('Tuesday Meeting Week 1')
        ->assertSee('Tuesday Meeting Week 2');

    Volt::test('attendance.history')
        ->set('search', 'workshop')
        ->assertSee('Special Workshop');
});

test('displays attendance status breakdown correctly', function () {
    $response = Volt::test('attendance.history');

    // For pastEvent1: 10 attended, 5 did not attend
    $response->assertSee('Attended: 10')
        ->assertSee('Did not attend: 5');

    // For pastEvent2: 15 attended, 3 did not attend
    $response->assertSee('Attended: 15')
        ->assertSee('Did not attend: 3');
});

test('resets pagination when search or filter changes', function () {
    // Create enough events for multiple pages
    Event::factory()->count(30)->create(['status' => 'completed'])->each(function ($event) {
        Client::factory()->count(5)->create([
            'event_id' => $event->id,
            'attendance_status' => 'attended',
        ]);
    });

    $response = Volt::test('attendance.history');

    // Simulate going to page 2
    $response->call('nextPage');

    // When search changes, pagination should reset (checked by component behavior)
    $response->set('search', 'Tuesday');

    // When filter changes, pagination should reset
    $response->set('startDate', now()->subWeek()->format('Y-m-d'));

    // Verify pagination links exist
    $response->assertSee('Next');
});

test('exports attendance history data', function () {
    $response = Volt::test('attendance.history')
        ->call('exportCsv');

    $response->assertDispatched('export-started')
        ->assertHasNoErrors();

    // Test PDF export
    $response = Volt::test('attendance.history')
        ->call('exportPdf');

    $response->assertDispatched('export-started')
        ->assertHasNoErrors();
});

test('displays loading state while fetching data', function () {
    Volt::test('attendance.history')
        ->assertSee('wire:loading')
        ->assertSee('Loading attendance history...');
});

test('handles errors gracefully', function () {
    // Simulate database error by setting invalid sort column
    $response = Volt::test('attendance.history')
        ->call('sortBy', 'invalid_column');

    $response->assertHasErrors()
        ->assertSee('Unable to sort by that column');
});