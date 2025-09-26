<?php

use App\Models\Client;
use App\Models\EmailJob;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('event can be created with required fields', function () {
    $event = Event::create([
        'name' => 'Tuesday Meeting',
        'event_date' => '2025-10-03',
        'event_time' => '14:00:00',
        'timezone' => 'America/New_York',
        'meeting_link' => 'https://zoom.us/meeting/123',
        'status' => 'active',
        'attendance_updated' => false,
    ]);

    expect($event)->toBeInstanceOf(Event::class)
        ->and($event->name)->toBe('Tuesday Meeting')
        ->and($event->event_date->format('Y-m-d'))->toBe('2025-10-03')
        ->and($event->status)->toBe('active')
        ->and($event->attendance_updated)->toBeFalse();
});

test('event validates date must be a Tuesday', function () {
    $event = Event::make([
        'name' => 'Monday Meeting',
        'event_date' => '2025-10-06', // This is a Monday
        'event_time' => '14:00:00',
        'timezone' => 'America/New_York',
        'meeting_link' => 'https://zoom.us/meeting/123',
    ]);

    expect($event->isValidTuesday())->toBeFalse();
});

test('event validates date must be in future', function () {
    $event = Event::make([
        'name' => 'Past Meeting',
        'event_date' => '2024-01-01',
        'event_time' => '14:00:00',
        'timezone' => 'America/New_York',
        'meeting_link' => 'https://zoom.us/meeting/123',
    ]);

    expect($event->isDateInFuture())->toBeFalse();
});

test('event has many clients relationship', function () {
    $event = Event::factory()->create();
    $clients = Client::factory()->count(3)->create(['event_id' => $event->id]);

    expect($event->clients)->toHaveCount(3)
        ->and($event->clients->first())->toBeInstanceOf(Client::class);
});

test('event has many email jobs relationship', function () {
    $event = Event::factory()->create();
    $emailJobs = EmailJob::factory()->count(5)->create(['event_id' => $event->id]);

    expect($event->emailJobs)->toHaveCount(5)
        ->and($event->emailJobs->first())->toBeInstanceOf(EmailJob::class);
});

test('event can calculate email schedule dates', function () {
    $event = Event::make([
        'event_date' => '2025-10-07', // Tuesday
    ]);

    $dates = $event->calculateEmailDates();

    expect($dates['welcome'])->toBe('2025-10-02') // 5 days before
        ->and($dates['reminder'])->toBe('2025-10-06') // 1 day before
        ->and($dates['post_event'])->toBe('2025-10-07') // event day evening
        ->and($dates['follow_up'])->toBe('2025-10-08'); // 1 day after
});

test('event status can be updated with cascading effects', function () {
    $event = Event::factory()->create(['status' => 'active']);
    $emailJobs = EmailJob::factory()->count(3)->create([
        'event_id' => $event->id,
        'status' => 'pending',
    ]);

    $event->updateStatus('cancelled');

    expect($event->fresh()->status)->toBe('cancelled');

    foreach ($event->fresh()->emailJobs as $job) {
        expect($job->status)->toBe('cancelled');
    }
});

test('event tracks registration count', function () {
    $event = Event::factory()->create();
    Client::factory()->count(5)->create(['event_id' => $event->id]);

    expect($event->registrationCount())->toBe(5);
});

test('event tracks attendance status', function () {
    $event = Event::factory()->create(['attendance_updated' => false]);

    $event->updateAttendance([
        'attended' => [1, 2, 3],
        'did_not_attend' => [4, 5],
    ]);

    expect($event->fresh()->attendance_updated)->toBeTrue()
        ->and($event->fresh()->attendance_updated_at)->not->toBeNull();
});

test('event activity log records changes', function () {
    $event = Event::factory()->create();

    $event->logActivity('status_changed', [
        'from' => 'active',
        'to' => 'completed',
    ]);

    expect($event->activities)->toHaveCount(1)
        ->and($event->activities->first()->action)->toBe('status_changed');
});
