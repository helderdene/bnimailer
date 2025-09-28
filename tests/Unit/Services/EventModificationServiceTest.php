<?php

use App\Models\Event;
use App\Models\Client;
use App\Models\EmailJob;
use App\Services\EventModificationService;
use App\Jobs\EventNotificationJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new EventModificationService();
    Queue::fake();
});

test('modifies event and notifies participants', function () {
    $event = Event::factory()->create([
        'name' => 'Original Meeting',
        'event_date' => '2025-10-07',
        'event_time' => '14:00:00',
    ]);

    $participants = Client::factory()->count(5)->create(['event_id' => $event->id]);

    $modifications = [
        'event_date' => '2025-10-14',
        'event_time' => '15:00:00',
    ];

    $result = $this->service->modifyEvent($event, $modifications, true);

    expect($result)->toBeTrue()
        ->and($event->fresh()->event_date->format('Y-m-d'))->toBe('2025-10-14')
        ->and($event->fresh()->event_time->format('H:i:s'))->toBe('15:00:00');

    Queue::assertPushed(EventNotificationJob::class, function ($job) use ($event) {
        return $job->event->id === $event->id && $job->type === 'modification';
    });

    Queue::assertPushed(EventNotificationJob::class, 5); // One per participant
});

test('modifies event without notifications when requested', function () {
    $event = Event::factory()->create();
    $participants = Client::factory()->count(3)->create(['event_id' => $event->id]);

    $modifications = ['name' => 'Updated Meeting'];

    $this->service->modifyEvent($event, $modifications, false);

    expect($event->fresh()->name)->toBe('Updated Meeting');
    Queue::assertNotPushed(EventNotificationJob::class);
});

test('cancels event and notifies participants', function () {
    $event = Event::factory()->create(['status' => 'active']);
    $participants = Client::factory()->count(3)->create(['event_id' => $event->id]);
    $emailJobs = EmailJob::factory()->count(4)->create([
        'event_id' => $event->id,
        'status' => 'pending',
    ]);

    $result = $this->service->cancelEvent($event, 'Unexpected conflict', true);

    expect($result)->toBeTrue()
        ->and($event->fresh()->is_cancelled)->toBeTrue()
        ->and($event->fresh()->cancellation_reason)->toBe('Unexpected conflict')
        ->and($event->fresh()->cancelled_at)->not->toBeNull();

    // Check email jobs are cancelled
    foreach ($event->emailJobs as $job) {
        expect($job->fresh()->status)->toBe('cancelled');
    }

    Queue::assertPushed(EventNotificationJob::class, function ($job) use ($event) {
        return $job->event->id === $event->id && $job->type === 'cancellation';
    });

    Queue::assertPushed(EventNotificationJob::class, 3); // One per participant
});

test('prevents cancellation of already cancelled event', function () {
    $event = Event::factory()->create([
        'is_cancelled' => true,
        'cancelled_at' => now(),
    ]);

    $result = $this->service->cancelEvent($event, 'Another reason');

    expect($result)->toBeFalse();
    Queue::assertNotPushed(EventNotificationJob::class);
});

test('reschedules email jobs when event date changes', function () {
    $event = Event::factory()->create(['event_date' => '2025-10-07']);

    $emailJobs = [
        EmailJob::factory()->create([
            'event_id' => $event->id,
            'type' => 'welcome',
            'scheduled_for' => '2025-10-02',
            'status' => 'pending',
        ]),
        EmailJob::factory()->create([
            'event_id' => $event->id,
            'type' => 'reminder',
            'scheduled_for' => '2025-10-06',
            'status' => 'pending',
        ]),
    ];

    $modifications = ['event_date' => '2025-10-14'];

    $this->service->modifyEvent($event, $modifications);
    $this->service->rescheduleEmailJobs($event);

    expect($emailJobs[0]->fresh()->scheduled_for->format('Y-m-d'))->toBe('2025-10-09') // 5 days before new date
        ->and($emailJobs[1]->fresh()->scheduled_for->format('Y-m-d'))->toBe('2025-10-13'); // 1 day before new date
});

test('tracks modification history', function () {
    $event = Event::factory()->create();

    $modifications = [
        'name' => 'New Name',
        'event_time' => '16:00:00',
    ];

    $this->service->modifyEvent($event, $modifications);

    $history = $this->service->getModificationHistory($event);

    expect($history)->toHaveCount(1)
        ->and($history[0]['changes'])->toHaveKeys(['name', 'event_time'])
        ->and($history[0]['modified_by'])->not->toBeNull()
        ->and($history[0]['modified_at'])->not->toBeNull();
});

test('validates modification constraints', function () {
    $event = Event::factory()->create(['event_date' => now()->addDay()]);

    // Cannot change to past date
    $result = $this->service->validateModification($event, [
        'event_date' => now()->subDay(),
    ]);

    expect($result['valid'])->toBeFalse()
        ->and($result['errors'])->toContain('Event date cannot be in the past');

    // Cannot change date if event is today or tomorrow
    Carbon::setTestNow(now()->subDay());
    $result = $this->service->validateModification($event, [
        'event_date' => now()->addWeek(),
    ]);

    expect($result['valid'])->toBeFalse()
        ->and($result['errors'])->toContain('Cannot reschedule events less than 48 hours away');

    Carbon::setTestNow();
});

test('sends different notification templates for different modification types', function () {
    $event = Event::factory()->create();
    $participant = Client::factory()->create(['event_id' => $event->id]);

    // Date change notification
    $this->service->modifyEvent($event, ['event_date' => now()->addWeek()], true);

    Queue::assertPushed(EventNotificationJob::class, function ($job) {
        return $job->template === 'event_date_changed';
    });

    Queue::fake(); // Reset queue

    // Time change notification
    $this->service->modifyEvent($event, ['event_time' => '16:00:00'], true);

    Queue::assertPushed(EventNotificationJob::class, function ($job) {
        return $job->template === 'event_time_changed';
    });

    Queue::fake(); // Reset queue

    // Location/link change notification
    $this->service->modifyEvent($event, ['meeting_link' => 'https://new-link.com'], true);

    Queue::assertPushed(EventNotificationJob::class, function ($job) {
        return $job->template === 'event_details_changed';
    });
});

test('bulk modifies recurring events', function () {
    $parentEvent = Event::factory()->create();
    $childEvents = Event::factory()->count(3)->create(['parent_event_id' => $parentEvent->id]);

    $modifications = [
        'meeting_link' => 'https://new-meeting.com',
        'description' => 'Updated description',
    ];

    $result = $this->service->bulkModifyRecurringEvents($parentEvent, $modifications);

    expect($result['modified'])->toBe(4) // Parent + 3 children
        ->and($result['failed'])->toBe(0);

    foreach ([$parentEvent, ...$childEvents] as $event) {
        expect($event->fresh()->meeting_link)->toBe('https://new-meeting.com')
            ->and($event->fresh()->description)->toBe('Updated description');
    }
});