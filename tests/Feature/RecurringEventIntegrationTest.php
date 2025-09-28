<?php

use App\Models\Event;
use App\Models\User;
use App\Models\Client;
use App\Services\RecurringEventService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

uses(RefreshDatabase::class);

test('user can create recurring event through UI', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post('/events/recurring', [
            'name' => 'Weekly Team Meeting',
            'event_date' => '2025-10-07',
            'event_time' => '14:00:00',
            'timezone' => 'America/New_York',
            'meeting_link' => 'https://zoom.us/meeting/123',
            'recurrence_pattern' => 'weekly',
            'recurrence_end_date' => '2025-10-28',
        ]);

    $response->assertStatus(201);

    expect(Event::where('name', 'Weekly Team Meeting')->count())->toBe(4)
        ->and(Event::where('parent_event_id', null)->count())->toBe(1)
        ->and(Event::where('parent_event_id', '!=', null)->count())->toBe(3);
});

test('user can modify all recurring events at once', function () {
    $user = User::factory()->create();
    $parentEvent = Event::factory()->create(['name' => 'Original Name']);
    Event::factory()->count(3)->create(['parent_event_id' => $parentEvent->id]);

    $response = $this->actingAs($user)
        ->put("/events/{$parentEvent->id}/modify", [
            'name' => 'Updated Name',
            'modify_all' => true,
            'notify_participants' => true,
        ]);

    $response->assertStatus(200);

    expect(Event::where('name', 'Updated Name')->count())->toBe(4);
});

test('user can cancel single occurrence of recurring event', function () {
    $user = User::factory()->create();
    $parentEvent = Event::factory()->create();
    $childEvent = Event::factory()->create(['parent_event_id' => $parentEvent->id]);

    $response = $this->actingAs($user)
        ->post("/events/{$childEvent->id}/cancel", [
            'reason' => 'Holiday conflict',
            'cancel_all' => false,
        ]);

    $response->assertStatus(200);

    expect($childEvent->fresh()->is_cancelled)->toBeTrue()
        ->and($parentEvent->fresh()->is_cancelled)->toBeFalse();
});

test('recurring events schedule appropriate email campaigns', function () {
    $service = new RecurringEventService();

    $parentEvent = Event::factory()->create([
        'event_date' => '2025-10-07',
        'recurrence_pattern' => 'weekly',
        'recurrence_end_date' => '2025-10-21',
    ]);

    $events = $service->createRecurringEvents($parentEvent);
    $allEvents = collect([$parentEvent])->merge($events);

    foreach ($allEvents as $event) {
        expect($event->emailJobs)->not->toBeEmpty()
            ->and($event->emailJobs->where('type', 'welcome')->count())->toBe(1)
            ->and($event->emailJobs->where('type', 'reminder')->count())->toBe(1)
            ->and($event->emailJobs->where('type', 'post_event')->count())->toBe(1)
            ->and($event->emailJobs->where('type', 'follow_up')->count())->toBe(1);
    }
});

test('participants receive notifications when recurring events are modified', function () {
    Queue::fake();

    $user = User::factory()->create();
    $parentEvent = Event::factory()->create();
    $childEvents = Event::factory()->count(2)->create(['parent_event_id' => $parentEvent->id]);

    // Add participants to all events
    foreach ([$parentEvent, ...$childEvents] as $event) {
        Client::factory()->count(3)->create(['event_id' => $event->id]);
    }

    $response = $this->actingAs($user)
        ->put("/events/{$parentEvent->id}/modify", [
            'meeting_link' => 'https://new-link.com',
            'modify_all' => true,
            'notify_participants' => true,
        ]);

    Queue::assertPushed(\App\Jobs\EventNotificationJob::class, 9); // 3 events × 3 participants
});

test('validates recurrence end date is after start date', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post('/events/recurring', [
            'name' => 'Invalid Recurring Event',
            'event_date' => '2025-10-14',
            'recurrence_pattern' => 'weekly',
            'recurrence_end_date' => '2025-10-07', // Before start date
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['recurrence_end_date']);
});

test('limits maximum number of recurring events', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post('/events/recurring', [
            'name' => 'Too Many Events',
            'event_date' => '2025-10-07',
            'recurrence_pattern' => 'weekly',
            'recurrence_end_date' => '2027-10-07', // 2 years of weekly events
        ]);

    $response->assertStatus(422)
        ->assertJson(['message' => 'Maximum 52 occurrences allowed for recurring events']);
});

test('handles timezone correctly for recurring events', function () {
    $service = new RecurringEventService();

    $parentEvent = Event::factory()->create([
        'event_date' => '2025-10-07',
        'event_time' => '14:00:00',
        'timezone' => 'America/New_York',
        'recurrence_pattern' => 'weekly',
        'recurrence_end_date' => '2025-11-04',
    ]);

    $events = $service->createRecurringEvents($parentEvent);

    foreach ($events as $event) {
        expect($event->timezone)->toBe('America/New_York')
            ->and($event->event_time->format('H:i:s'))->toBe('14:00:00');

        // Check that dates account for DST change (Nov 2, 2025)
        if ($event->event_date->greaterThan('2025-11-02')) {
            // After DST ends, verify proper handling
            expect($event->event_time)->toBe($parentEvent->event_time);
        }
    }
});

test('preserves participant registrations when duplicating events', function () {
    $parentEvent = Event::factory()->create([
        'recurrence_pattern' => 'weekly',
        'recurrence_end_date' => now()->addWeeks(2),
    ]);

    $participants = Client::factory()->count(5)->create(['event_id' => $parentEvent->id]);

    $service = new RecurringEventService();
    $childEvents = $service->createRecurringEvents($parentEvent, true); // duplicate_participants = true

    foreach ($childEvents as $childEvent) {
        expect($childEvent->clients)->toHaveCount(5);

        foreach ($childEvent->clients as $client) {
            $original = $participants->firstWhere('email', $client->email);
            expect($client->name)->toBe($original->name)
                ->and($client->phone)->toBe($original->phone);
        }
    }
});