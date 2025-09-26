<?php

use App\Jobs\Emails\ReminderEmailJob;
use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Models\Event;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Queue::fake();
});

test('reminder email job can be dispatched', function () {
    $campaign = EmailCampaign::factory()->create([
        'campaign_type' => 'reminder_5day',
        'status' => 'scheduled',
    ]);

    $emailLog = EmailLog::factory()->create([
        'campaign_id' => $campaign->id,
        'status' => 'pending',
        'email_type' => 'reminder_5day',
    ]);

    ReminderEmailJob::dispatch($emailLog);

    Queue::assertPushed(ReminderEmailJob::class, function ($job) use ($emailLog) {
        return $job->emailLog->id === $emailLog->id;
    });
});

test('reminder email job sends 5-day reminder email', function () {
    $event = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'event_date' => now()->addDays(5),
    ]);

    $client = Client::factory()->create([
        'event_id' => $event->id,
        'email' => 'test@example.com',
    ]);

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'reminder_5day',
    ]);

    $emailLog = EmailLog::factory()->create([
        'campaign_id' => $campaign->id,
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'reminder_5day',
        'recipient_email' => $client->email,
        'status' => 'pending',
    ]);

    $job = new ReminderEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('sent')
        ->and($emailLog->fresh()->sent_at)->not->toBeNull();

    Mail::assertSent(\App\Mail\ReminderEmail::class, function ($mail) use ($client) {
        return $mail->hasTo($client->email);
    });
});

test('reminder email job sends 1-day reminder email', function () {
    $event = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'event_date' => now()->addDay(),
    ]);

    $client = Client::factory()->create([
        'event_id' => $event->id,
        'email' => 'test@example.com',
    ]);

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'reminder_1day',
    ]);

    $emailLog = EmailLog::factory()->create([
        'campaign_id' => $campaign->id,
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'reminder_1day',
        'recipient_email' => $client->email,
        'status' => 'pending',
    ]);

    $job = new ReminderEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('sent')
        ->and($emailLog->fresh()->sent_at)->not->toBeNull();

    Mail::assertSent(\App\Mail\ReminderEmail::class, function ($mail) use ($client) {
        return $mail->hasTo($client->email);
    });
});

test('reminder email job handles failure gracefully', function () {
    $emailLog = EmailLog::factory()->create([
        'status' => 'pending',
        'email_type' => 'reminder_5day',
    ]);

    Mail::shouldReceive('to')->andReturnSelf();
    Mail::shouldReceive('send')->andThrow(new Exception('SMTP Error'));

    $job = new ReminderEmailJob($emailLog);

    try {
        $job->handle();
    } catch (Exception $e) {
        // Expected to throw
    }

    expect($emailLog->fresh()->status)->toBe('failed')
        ->and($emailLog->fresh()->error_message)->toContain('SMTP Error');
});

test('reminder email job skips already sent emails', function () {
    $emailLog = EmailLog::factory()->sent()->create([
        'email_type' => 'reminder_5day',
    ]);

    $job = new ReminderEmailJob($emailLog);
    $job->handle();

    Mail::assertNothingSent();
    expect($emailLog->fresh()->status)->toBe('sent');
});

test('reminder email job skips cancelled emails', function () {
    $emailLog = EmailLog::factory()->cancelled()->create([
        'email_type' => 'reminder_5day',
    ]);

    $job = new ReminderEmailJob($emailLog);
    $job->handle();

    Mail::assertNothingSent();
    expect($emailLog->fresh()->status)->toBe('cancelled');
});

test('reminder email job updates campaign statistics after sending', function () {
    $campaign = EmailCampaign::factory()->create([
        'campaign_type' => 'reminder_5day',
        'status' => 'processing',
    ]);

    $emailLogs = EmailLog::factory()->count(5)->create([
        'campaign_id' => $campaign->id,
        'status' => 'pending',
        'email_type' => 'reminder_5day',
    ]);

    foreach ($emailLogs as $log) {
        $job = new ReminderEmailJob($log);
        $job->handle();
    }

    $stats = $campaign->fresh()->getStatistics();
    expect($stats['sent'])->toBe(5)
        ->and($stats['pending'])->toBe(0);
});

test('reminder email job retries on temporary failure', function () {
    $emailLog = EmailLog::factory()->create([
        'status' => 'pending',
        'email_type' => 'reminder_5day',
        'metadata' => ['retry_count' => 0],
    ]);

    $job = new ReminderEmailJob($emailLog);
    expect($job->tries)->toBe(3)
        ->and($job->backoff())->toBe([60, 300, 900]); // 1min, 5min, 15min
});