<?php

use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Models\Client;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

uses(RefreshDatabase::class);

test('email log can be created with required fields', function () {
    $event = Event::factory()->create();
    $client = Client::factory()->create();
    $campaign = EmailCampaign::factory()->create();

    $log = EmailLog::create([
        'campaign_id' => $campaign->id,
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'reminder_5day',
        'recipient_email' => 'user@example.com',
        'subject' => 'Reminder: Event in 5 Days',
        'status' => 'pending',
    ]);

    expect($log)->toBeInstanceOf(EmailLog::class)
        ->and($log->email_type)->toBe('reminder_5day')
        ->and($log->status)->toBe('pending')
        ->and($log->recipient_email)->toBe('user@example.com');
});

test('email log belongs to a campaign', function () {
    $campaign = EmailCampaign::factory()->create();
    $log = EmailLog::factory()->create(['campaign_id' => $campaign->id]);

    expect($log->campaign)->toBeInstanceOf(EmailCampaign::class)
        ->and($log->campaign->id)->toBe($campaign->id);
});

test('email log belongs to a client', function () {
    $client = Client::factory()->create();
    $log = EmailLog::factory()->create(['client_id' => $client->id]);

    expect($log->client)->toBeInstanceOf(Client::class)
        ->and($log->client->id)->toBe($client->id);
});

test('email log belongs to an event', function () {
    $event = Event::factory()->create();
    $log = EmailLog::factory()->create(['event_id' => $event->id]);

    expect($log->event)->toBeInstanceOf(Event::class)
        ->and($log->event->id)->toBe($event->id);
});

test('email log can be marked as sent', function () {
    $log = EmailLog::factory()->create(['status' => 'pending']);

    $log->markAsSent();

    expect($log->fresh()->status)->toBe('sent')
        ->and($log->fresh()->sent_at)->not->toBeNull()
        ->and($log->fresh()->sent_at)->toBeInstanceOf(Carbon::class);
});

test('email log can be marked as failed', function () {
    $log = EmailLog::factory()->create(['status' => 'pending']);
    $errorMessage = 'SMTP connection refused';

    $log->markAsFailed($errorMessage);

    expect($log->fresh()->status)->toBe('failed')
        ->and($log->fresh()->failed_at)->not->toBeNull()
        ->and($log->fresh()->error_message)->toBe($errorMessage);
});

test('email log can be marked as bounced', function () {
    $log = EmailLog::factory()->create(['status' => 'sent']);
    $bounceReason = 'Mailbox does not exist';

    $log->markAsBounced($bounceReason);

    expect($log->fresh()->status)->toBe('bounced')
        ->and($log->fresh()->error_message)->toBe($bounceReason);
});

test('email log scope for pending emails', function () {
    EmailLog::factory()->count(5)->create(['status' => 'pending']);
    EmailLog::factory()->count(3)->create(['status' => 'sent']);
    EmailLog::factory()->count(2)->create(['status' => 'failed']);

    $pendingLogs = EmailLog::pending()->get();

    expect($pendingLogs)->toHaveCount(5)
        ->and($pendingLogs->every(fn($log) => $log->status === 'pending'))->toBeTrue();
});

test('email log scope for failed emails', function () {
    EmailLog::factory()->count(2)->create(['status' => 'failed']);
    EmailLog::factory()->count(3)->create(['status' => 'sent']);

    $failedLogs = EmailLog::failed()->get();

    expect($failedLogs)->toHaveCount(2)
        ->and($failedLogs->every(fn($log) => $log->status === 'failed'))->toBeTrue();
});

test('email log scope for emails by type', function () {
    EmailLog::factory()->count(3)->create(['email_type' => 'reminder_5day']);
    EmailLog::factory()->count(2)->create(['email_type' => 'reminder_1day']);
    EmailLog::factory()->count(4)->create(['email_type' => 'attendance_based']);

    $reminderLogs = EmailLog::byType('reminder_5day')->get();

    expect($reminderLogs)->toHaveCount(3)
        ->and($reminderLogs->every(fn($log) => $log->email_type === 'reminder_5day'))->toBeTrue();
});

test('email log scope for emails by date range', function () {
    EmailLog::factory()->count(3)->create([
        'created_at' => Carbon::now()->subDays(10),
    ]);

    EmailLog::factory()->count(5)->create([
        'created_at' => Carbon::now()->subDays(2),
    ]);

    EmailLog::factory()->count(2)->create([
        'created_at' => Carbon::now(),
    ]);

    $recentLogs = EmailLog::createdBetween(
        Carbon::now()->subDays(3),
        Carbon::now()
    )->get();

    expect($recentLogs)->toHaveCount(7);
});

test('email log can store and retrieve metadata', function () {
    $metadata = [
        'message_id' => 'msg_123456',
        'provider' => 'sendgrid',
        'template_version' => 'v2',
        'custom_headers' => ['X-Custom' => 'value'],
    ];

    $log = EmailLog::factory()->create();
    $log->setMetadata($metadata);

    $retrievedMetadata = $log->fresh()->getMetadata();

    expect($retrievedMetadata)->toBe($metadata)
        ->and($retrievedMetadata['message_id'])->toBe('msg_123456')
        ->and($retrievedMetadata['provider'])->toBe('sendgrid');
});

test('email log can calculate delivery time', function () {
    $log = EmailLog::factory()->create([
        'status' => 'sent',
        'created_at' => Carbon::now()->subMinutes(5),
        'sent_at' => Carbon::now(),
    ]);

    $deliveryTime = $log->getDeliveryTime();

    expect($deliveryTime)->toBe(300); // 5 minutes in seconds
});

test('email log can check if retryable', function () {
    $pendingLog = EmailLog::factory()->create(['status' => 'pending']);
    $failedLog = EmailLog::factory()->create([
        'status' => 'failed',
        'created_at' => Carbon::now()->subMinutes(10),
    ]);
    $oldFailedLog = EmailLog::factory()->create([
        'status' => 'failed',
        'created_at' => Carbon::now()->subHours(25),
    ]);
    $sentLog = EmailLog::factory()->create(['status' => 'sent']);

    expect($pendingLog->isRetryable())->toBeTrue()
        ->and($failedLog->isRetryable())->toBeTrue()
        ->and($oldFailedLog->isRetryable())->toBeFalse() // too old
        ->and($sentLog->isRetryable())->toBeFalse();
});

test('email log tracks retry attempts', function () {
    $log = EmailLog::factory()->create([
        'status' => 'failed',
        'metadata' => json_encode(['retry_count' => 0]),
    ]);

    $log->incrementRetryCount();
    expect($log->fresh()->getRetryCount())->toBe(1);

    $log->incrementRetryCount();
    expect($log->fresh()->getRetryCount())->toBe(2);

    $log->incrementRetryCount();
    expect($log->fresh()->getRetryCount())->toBe(3)
        ->and($log->fresh()->hasExceededRetryLimit())->toBeTrue();
});