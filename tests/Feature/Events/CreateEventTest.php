<?php

use App\Models\EmailJob;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('event creation page can be rendered', function () {
    $response = $this->get('/events/create');

    $response->assertStatus(200);
    $response->assertSee('Create Event');
});

test('event creation component can be mounted', function () {
    Volt::test('events.create')
        ->assertSee('Event Name')
        ->assertSee('Event Date')
        ->assertSee('Meeting Link');
});

test('can create event with valid data', function () {
    $nextTuesday = now()->next('Tuesday');

    Volt::test('events.create')
        ->set('name', 'Weekly Team Meeting')
        ->set('event_date', $nextTuesday->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/New_York')
        ->set('meeting_link', 'https://zoom.us/j/123456789')
        ->set('description', 'Weekly team sync meeting')
        ->set('max_participants', 50)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect('/events');

    // Verify event was created
    $this->assertDatabaseHas('events', [
        'name' => 'Weekly Team Meeting',
        'event_date' => $nextTuesday->format('Y-m-d'),
        'status' => 'active',
    ]);

    // Verify email jobs were created (5 types)
    $event = Event::where('name', 'Weekly Team Meeting')->first();
    expect(EmailJob::where('event_id', $event->id)->count())->toBe(0); // No jobs until clients register
});

test('validates event date must be a Tuesday', function () {
    $monday = now()->next('Monday');

    Volt::test('events.create')
        ->set('name', 'Weekly Team Meeting')
        ->set('event_date', $monday->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/New_York')
        ->set('meeting_link', 'https://zoom.us/j/123456789')
        ->call('save')
        ->assertHasErrors(['event_date' => 'tuesday']);
});

test('validates event date must be in future', function () {
    $pastDate = now()->subWeek()->startOfWeek()->addDay(); // Last Tuesday

    Volt::test('events.create')
        ->set('name', 'Weekly Team Meeting')
        ->set('event_date', $pastDate->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/New_York')
        ->set('meeting_link', 'https://zoom.us/j/123456789')
        ->call('save')
        ->assertHasErrors(['event_date' => 'future']);
});

test('validates required fields', function () {
    Volt::test('events.create')
        ->call('save')
        ->assertHasErrors([
            'name' => 'required',
            'event_date' => 'required',
            'event_time' => 'required',
            'meeting_link' => 'required',
        ]);
});

test('validates meeting link format', function () {
    $nextTuesday = now()->next('Tuesday');

    Volt::test('events.create')
        ->set('name', 'Weekly Team Meeting')
        ->set('event_date', $nextTuesday->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/New_York')
        ->set('meeting_link', 'not-a-valid-url')
        ->call('save')
        ->assertHasErrors(['meeting_link' => 'url']);
});

test('shows calendar widget for date selection', function () {
    Volt::test('events.create')
        ->assertSee('data-calendar')
        ->assertSee('Tuesday only');
});

test('timezone defaults to America/New_York', function () {
    Volt::test('events.create')
        ->assertSet('timezone', 'America/New_York');
});

test('can set maximum participants', function () {
    $nextTuesday = now()->next('Tuesday');

    Volt::test('events.create')
        ->set('name', 'Limited Meeting')
        ->set('event_date', $nextTuesday->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/Chicago')
        ->set('meeting_link', 'https://zoom.us/j/123456789')
        ->set('max_participants', 10)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('events', [
        'name' => 'Limited Meeting',
        'max_participants' => 10,
    ]);
});

test('shows success message after event creation', function () {
    $nextTuesday = now()->next('Tuesday');

    Volt::test('events.create')
        ->set('name', 'New Event')
        ->set('event_date', $nextTuesday->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/New_York')
        ->set('meeting_link', 'https://zoom.us/j/123456789')
        ->call('save')
        ->assertDispatched('event-created')
        ->assertRedirect('/events');
});

test('trims and sanitizes input data', function () {
    $nextTuesday = now()->next('Tuesday');

    Volt::test('events.create')
        ->set('name', '  Weekly Meeting  ')
        ->set('event_date', $nextTuesday->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/New_York')
        ->set('meeting_link', '  https://zoom.us/j/123456789  ')
        ->call('save');

    $this->assertDatabaseHas('events', [
        'name' => 'Weekly Meeting',
        'meeting_link' => 'https://zoom.us/j/123456789',
    ]);
});

test('prevents duplicate event creation on double submit', function () {
    $nextTuesday = now()->next('Tuesday');

    $component = Volt::test('events.create')
        ->set('name', 'Duplicate Test Event')
        ->set('event_date', $nextTuesday->format('Y-m-d'))
        ->set('event_time', '14:00')
        ->set('timezone', 'America/New_York')
        ->set('meeting_link', 'https://zoom.us/j/123456789');

    $component->call('save');
    $component->call('save'); // Double submit

    // Should only have one event
    expect(Event::where('name', 'Duplicate Test Event')->count())->toBe(1);
});
