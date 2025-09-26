<?php

use App\Models\Client;
use App\Models\EmailJob;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('email job can be created with required fields', function () {
    $event = Event::factory()->create();
    $client = Client::factory()->create(['event_id' => $event->id]);

    $emailJob = EmailJob::create([
        'event_id' => $event->id,
        'client_id' => $client->id,
        'email_type' => 'welcome',
        'scheduled_date' => '2025-10-02',
        'status' => 'pending',
        'recipient_email' => $client->email,
    ]);

    expect($emailJob)->toBeInstanceOf(EmailJob::class)
        ->and($emailJob->email_type)->toBe('welcome')
        ->and($emailJob->status)->toBe('pending')
        ->and($emailJob->scheduled_date->format('Y-m-d'))->toBe('2025-10-02');
});

test('email job belongs to an event', function () {
    $event = Event::factory()->create();
    $emailJob = EmailJob::factory()->create(['event_id' => $event->id]);

    expect($emailJob->event)->toBeInstanceOf(Event::class)
        ->and($emailJob->event->id)->toBe($event->id);
});

test('email job belongs to a client', function () {
    $client = Client::factory()->create();
    $emailJob = EmailJob::factory()->create(['client_id' => $client->id]);

    expect($emailJob->client)->toBeInstanceOf(Client::class)
        ->and($emailJob->client->id)->toBe($client->id);
});

test('email job validates email type enum', function () {
    $validTypes = ['welcome', 'reminder', 'success', 'no_show', 'follow_up'];

    foreach ($validTypes as $type) {
        $emailJob = EmailJob::make(['email_type' => $type]);
        expect($emailJob->isValidEmailType())->toBeTrue();
    }

    $emailJob = EmailJob::make(['email_type' => 'invalid']);
    expect($emailJob->isValidEmailType())->toBeFalse();
});

test('email job validates status enum', function () {
    $validStatuses = ['pending', 'sent', 'failed', 'cancelled'];

    foreach ($validStatuses as $status) {
        $emailJob = EmailJob::make(['status' => $status]);
        expect($emailJob->isValidStatus())->toBeTrue();
    }

    $emailJob = EmailJob::make(['status' => 'invalid']);
    expect($emailJob->isValidStatus())->toBeFalse();
});

test('email job can be marked as sent', function () {
    $emailJob = EmailJob::factory()->create(['status' => 'pending']);

    $emailJob->markAsSent();

    expect($emailJob->fresh()->status)->toBe('sent')
        ->and($emailJob->fresh()->sent_at)->not->toBeNull();
});

test('email job can be marked as failed', function () {
    $emailJob = EmailJob::factory()->create(['status' => 'pending']);

    $emailJob->markAsFailed('SMTP connection error');

    expect($emailJob->fresh()->status)->toBe('failed')
        ->and($emailJob->fresh()->error_message)->toBe('SMTP connection error')
        ->and($emailJob->fresh()->attempts)->toBe(1);
});

test('email job can be retried', function () {
    $emailJob = EmailJob::factory()->create([
        'status' => 'failed',
        'attempts' => 2,
    ]);

    $emailJob->retry();

    expect($emailJob->fresh()->status)->toBe('pending')
        ->and($emailJob->fresh()->attempts)->toBe(3);
});

test('email job can be cancelled', function () {
    $emailJob = EmailJob::factory()->create(['status' => 'pending']);

    $emailJob->cancel();

    expect($emailJob->fresh()->status)->toBe('cancelled');
});

test('email job scope for pending jobs', function () {
    EmailJob::factory()->create(['status' => 'pending']);
    EmailJob::factory()->create(['status' => 'sent']);
    EmailJob::factory()->create(['status' => 'pending']);
    EmailJob::factory()->create(['status' => 'failed']);

    $pendingJobs = EmailJob::pending()->get();

    expect($pendingJobs)->toHaveCount(2);
});

test('email job scope for jobs due to be sent', function () {
    // Create a single event and client to share across all jobs
    $event = Event::factory()->create();
    $client = Client::factory()->create(['event_id' => $event->id]);

    // Create email jobs with specific scheduled dates - explicitly avoiding factory defaults
    $yesterday = new EmailJob([
        'event_id' => $event->id,
        'client_id' => $client->id,
        'email_type' => 'welcome',
        'status' => 'pending',
        'scheduled_date' => now()->subDay()->format('Y-m-d'),
        'recipient_email' => $client->email,
        'subject' => 'Test Subject',
    ]);
    $yesterday->save();

    $tomorrow = new EmailJob([
        'event_id' => $event->id,
        'client_id' => $client->id,
        'email_type' => 'reminder',
        'status' => 'pending',
        'scheduled_date' => now()->addDay()->format('Y-m-d'),
        'recipient_email' => $client->email,
        'subject' => 'Test Subject',
    ]);
    $tomorrow->save();

    $today = new EmailJob([
        'event_id' => $event->id,
        'client_id' => $client->id,
        'email_type' => 'follow_up',
        'status' => 'pending',
        'scheduled_date' => now()->format('Y-m-d'),
        'recipient_email' => $client->email,
        'subject' => 'Test Subject',
    ]);
    $today->save();

    // The due() scope should return jobs scheduled for today or earlier with status pending
    $dueJobs = EmailJob::due()
        ->whereIn('id', [$yesterday->id, $tomorrow->id, $today->id])
        ->get();

    // We should get 2 jobs: yesterday and today (not tomorrow)
    expect($dueJobs)->toHaveCount(2)
        ->and($dueJobs->pluck('id')->toArray())->toContain($yesterday->id, $today->id)
        ->and($dueJobs->pluck('id')->toArray())->not->toContain($tomorrow->id);
});

test('email job tracks processing metadata', function () {
    $emailJob = EmailJob::factory()->create();

    $emailJob->updateMetadata([
        'message_id' => 'abc123',
        'provider' => 'sendgrid',
        'response_code' => 200,
    ]);

    expect($emailJob->fresh()->metadata)->not->toBeNull()
        ->and($emailJob->fresh()->metadata['message_id'])->toBe('abc123');
});

test('post event emails wait for attendance update', function () {
    $event = Event::factory()->create(['attendance_updated' => false]);
    $emailJob = EmailJob::factory()->create([
        'event_id' => $event->id,
        'email_type' => 'success',
        'status' => 'pending',
    ]);

    expect($emailJob->shouldWaitForAttendance())->toBeTrue();

    $event->update(['attendance_updated' => true]);
    // Need to refresh the email job to get the updated event relation
    $emailJob->refresh();
    expect($emailJob->shouldWaitForAttendance())->toBeFalse();
});
