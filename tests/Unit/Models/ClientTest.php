<?php

use App\Models\Client;
use App\Models\EmailJob;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('client can be created with required fields', function () {
    $event = Event::factory()->create();

    $client = Client::create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'event_id' => $event->id,
        'registration_date' => now(),
        'attendance_status' => 'pending',
    ]);

    expect($client)->toBeInstanceOf(Client::class)
        ->and($client->name)->toBe('John Doe')
        ->and($client->email)->toBe('john@example.com')
        ->and($client->attendance_status)->toBe('pending');
});

test('client belongs to an event', function () {
    $event = Event::factory()->create();
    $client = Client::factory()->create(['event_id' => $event->id]);

    expect($client->event)->toBeInstanceOf(Event::class)
        ->and($client->event->id)->toBe($event->id);
});

test('client has many email jobs', function () {
    $client = Client::factory()->create();
    $emailJobs = EmailJob::factory()->count(5)->create(['client_id' => $client->id]);

    expect($client->emailJobs)->toHaveCount(5)
        ->and($client->emailJobs->first())->toBeInstanceOf(EmailJob::class);
});

test('client email must be unique within an event', function () {
    $event = Event::factory()->create();

    Client::create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'event_id' => $event->id,
    ]);

    $duplicate = Client::make([
        'name' => 'Jane Doe',
        'email' => 'john@example.com',
        'event_id' => $event->id,
    ]);

    expect($duplicate->isDuplicateEmail())->toBeTrue();
});

test('client email can exist in different events', function () {
    $event1 = Event::factory()->create();
    $event2 = Event::factory()->create();

    $client1 = Client::create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'event_id' => $event1->id,
    ]);

    $client2 = Client::create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'event_id' => $event2->id,
    ]);

    expect($client1->id)->not->toBe($client2->id)
        ->and($client1->email)->toBe($client2->email);
});

test('client attendance status can be updated', function () {
    $client = Client::factory()->create(['attendance_status' => 'pending']);

    $client->markAsAttended();
    expect($client->fresh()->attendance_status)->toBe('attended');

    $client->markAsDidNotAttend();
    expect($client->fresh()->attendance_status)->toBe('did_not_attend');
});

test('client registration triggers email job creation', function () {
    $event = Event::factory()->create();
    $client = Client::factory()->create(['event_id' => $event->id]);

    $client->createEmailCampaign();

    expect($client->emailJobs)->toHaveCount(5) // 5 email types
        ->and($client->emailJobs->pluck('email_type')->toArray())
        ->toContain('welcome', 'reminder', 'success', 'no_show', 'follow_up');
});

test('client soft delete maintains data integrity', function () {
    $client = Client::factory()->create();
    $clientId = $client->id;

    $client->delete();

    // After soft delete, fresh() on a soft deleted model still returns the model
    // but with deleted_at set. We should check if it's trashed instead.
    expect($client->trashed())->toBeTrue()
        ->and(Client::withTrashed()->find($clientId))->not->toBeNull();
});

test('client can be searched by email', function () {
    Event::factory()->create(['id' => 1]);
    Client::factory()->create(['email' => 'test@example.com', 'event_id' => 1]);
    Client::factory()->create(['email' => 'other@example.com', 'event_id' => 1]);

    $results = Client::searchByEmail('test')->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->email)->toBe('test@example.com');
});

test('client registration date is automatically set', function () {
    $client = Client::factory()->create();

    expect($client->registration_date)->not->toBeNull()
        ->and($client->registration_date)->toBeInstanceOf(\Carbon\Carbon::class);
});
