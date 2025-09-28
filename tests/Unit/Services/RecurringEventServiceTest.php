<?php

use App\Models\Client;
use App\Models\Event;
use App\Services\RecurringEventService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new RecurringEventService();
});

test('calculates weekly recurring dates correctly', function () {
    $startDate = Carbon::parse('2025-10-07'); // Tuesday
    $endDate = Carbon::parse('2025-11-04');

    $dates = $this->service->calculateRecurringDates($startDate, $endDate, 'weekly');

    expect($dates)->toHaveCount(5)
        ->and($dates[0]->format('Y-m-d'))->toBe('2025-10-07')
        ->and($dates[1]->format('Y-m-d'))->toBe('2025-10-14')
        ->and($dates[2]->format('Y-m-d'))->toBe('2025-10-21')
        ->and($dates[3]->format('Y-m-d'))->toBe('2025-10-28')
        ->and($dates[4]->format('Y-m-d'))->toBe('2025-11-04');
});

test('calculates bi-weekly recurring dates correctly', function () {
    $startDate = Carbon::parse('2025-10-07'); // Tuesday
    $endDate = Carbon::parse('2025-11-18');

    $dates = $this->service->calculateRecurringDates($startDate, $endDate, 'bi-weekly');

    expect($dates)->toHaveCount(4)
        ->and($dates[0]->format('Y-m-d'))->toBe('2025-10-07')
        ->and($dates[1]->format('Y-m-d'))->toBe('2025-10-21')
        ->and($dates[2]->format('Y-m-d'))->toBe('2025-11-04')
        ->and($dates[3]->format('Y-m-d'))->toBe('2025-11-18');
});

test('calculates monthly recurring dates correctly', function () {
    $startDate = Carbon::parse('2025-10-07'); // First Tuesday of October
    $endDate = Carbon::parse('2026-01-31');

    $dates = $this->service->calculateRecurringDates($startDate, $endDate, 'monthly');

    expect($dates)->toHaveCount(4)
        ->and($dates[0]->format('Y-m-d'))->toBe('2025-10-07')
        ->and($dates[1]->format('Y-m-d'))->toBe('2025-11-04') // First Tuesday of November
        ->and($dates[2]->format('Y-m-d'))->toBe('2025-12-02') // First Tuesday of December
        ->and($dates[3]->format('Y-m-d'))->toBe('2026-01-06'); // First Tuesday of January
});

test('handles no recurrence pattern', function () {
    $startDate = Carbon::parse('2025-10-07');
    $endDate = Carbon::parse('2025-11-04');

    $dates = $this->service->calculateRecurringDates($startDate, $endDate, 'none');

    expect($dates)->toHaveCount(1)
        ->and($dates[0]->format('Y-m-d'))->toBe('2025-10-07');
});

test('validates recurrence pattern', function () {
    expect($this->service->isValidPattern('weekly'))->toBeTrue()
        ->and($this->service->isValidPattern('bi-weekly'))->toBeTrue()
        ->and($this->service->isValidPattern('monthly'))->toBeTrue()
        ->and($this->service->isValidPattern('none'))->toBeTrue()
        ->and($this->service->isValidPattern('invalid'))->toBeFalse();
});

test('creates recurring events from parent event', function () {
    $parentEvent = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'event_date' => '2025-10-07',
        'recurrence_pattern' => 'weekly',
        'recurrence_end_date' => '2025-10-28',
    ]);

    $events = $this->service->createRecurringEvents($parentEvent);

    expect($events)->toHaveCount(3) // Excluding the parent event
        ->and($events[0]->event_date->format('Y-m-d'))->toBe('2025-10-14')
        ->and($events[1]->event_date->format('Y-m-d'))->toBe('2025-10-21')
        ->and($events[2]->event_date->format('Y-m-d'))->toBe('2025-10-28')
        ->and($events[0]->parent_event_id)->toBe($parentEvent->id);
});

test('schedules email jobs for recurring events', function () {
    $parentEvent = Event::factory()->create([
        'event_date' => '2025-10-07',
        'recurrence_pattern' => 'weekly',
        'recurrence_end_date' => '2025-10-21',
        'email_campaign_enabled' => true,
    ]);

    // Add clients to parent event
    $clients = Client::factory()->count(2)->create(['event_id' => $parentEvent->id]);

    // Create recurring events with duplicate participants flag
    $events = $this->service->createRecurringEvents($parentEvent, true);

    foreach ($events as $event) {
        $event->refresh(); // Reload the event to get the relationships
        expect($event->emailJobs)->toHaveCount(8) // 4 types × 2 clients
            ->and($event->emailJobs->pluck('email_type')->unique()->toArray())
            ->toContain('welcome', 'reminder', 'success', 'follow_up');
    }
});

test('handles maximum recurrence limit', function () {
    $startDate = Carbon::parse('2025-10-07');
    $endDate = Carbon::parse('2027-10-07'); // 2 years

    $dates = $this->service->calculateRecurringDates($startDate, $endDate, 'weekly');

    expect($dates->count())->toBeLessThanOrEqual(52); // Max 52 weekly occurrences
});

test('excludes past dates from recurrence calculation', function () {
    Carbon::setTestNow('2025-10-15');

    $startDate = Carbon::parse('2025-10-07'); // Past date
    $endDate = Carbon::parse('2025-11-04');

    $dates = $this->service->calculateFutureRecurringDates($startDate, $endDate, 'weekly');

    expect($dates)->toHaveCount(3)
        ->and($dates->values()[0]->format('Y-m-d'))->toBe('2025-10-21')
        ->and($dates->values()[1]->format('Y-m-d'))->toBe('2025-10-28')
        ->and($dates->values()[2]->format('Y-m-d'))->toBe('2025-11-04');

    Carbon::setTestNow();
});

test('updates child events when parent event is modified', function () {
    $parentEvent = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'meeting_link' => 'https://zoom.us/old-link',
    ]);

    $childEvents = Event::factory()->count(3)->create([
        'parent_event_id' => $parentEvent->id,
        'meeting_link' => 'https://zoom.us/old-link',
    ]);

    $this->service->updateChildEvents($parentEvent, [
        'meeting_link' => 'https://zoom.us/new-link',
        'description' => 'Updated description',
    ]);

    foreach ($childEvents as $child) {
        expect($child->fresh()->meeting_link)->toBe('https://zoom.us/new-link')
            ->and($child->fresh()->description)->toBe('Updated description');
    }
});

test('cancels all child events when parent is cancelled', function () {
    $parentEvent = Event::factory()->create(['status' => 'active']);
    $childEvents = Event::factory()->count(3)->create([
        'parent_event_id' => $parentEvent->id,
        'status' => 'active',
    ]);

    $this->service->cancelRecurringEvents($parentEvent, 'Schedule change');

    expect($parentEvent->fresh()->is_cancelled)->toBeTrue()
        ->and($parentEvent->fresh()->cancellation_reason)->toBe('Schedule change');

    foreach ($childEvents as $child) {
        expect($child->fresh()->is_cancelled)->toBeTrue()
            ->and($child->fresh()->cancellation_reason)->toBe('Schedule change');
    }
});