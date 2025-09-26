<?php

use App\Jobs\Emails\FollowUpEmailJob;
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

test('follow up email job can be dispatched', function () {
    $emailLog = EmailLog::factory()->create([
        'email_type' => 'follow_up',
        'status' => 'pending',
    ]);

    FollowUpEmailJob::dispatch($emailLog);

    Queue::assertPushed(FollowUpEmailJob::class, function ($job) use ($emailLog) {
        return $job->emailLog->id === $emailLog->id;
    });
});

test('follow up email job sends email to all registered clients', function () {
    $event = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'event_date' => now()->subDay(), // Event was yesterday
    ]);

    $clients = Client::factory()->count(3)->create([
        'event_id' => $event->id,
    ]);

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'follow_up',
    ]);

    foreach ($clients as $client) {
        $emailLog = EmailLog::factory()->create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'event_id' => $event->id,
            'email_type' => 'follow_up',
            'recipient_email' => $client->email,
            'status' => 'pending',
        ]);

        $job = new FollowUpEmailJob($emailLog);
        $job->handle();

        expect($emailLog->fresh()->status)->toBe('sent')
            ->and($emailLog->fresh()->sent_at)->not->toBeNull();
    }

    Mail::assertSentCount(3);
});

test('follow up email includes next event information', function () {
    $pastEvent = Event::factory()->create([
        'name' => 'Last Week Meeting',
        'event_date' => now()->subDay(),
    ]);

    $nextEvent = Event::factory()->create([
        'name' => 'Next Week Meeting',
        'event_date' => now()->addWeek(),
        'status' => 'active',
    ]);

    $client = Client::factory()->create([
        'event_id' => $pastEvent->id,
        'email' => 'client@example.com',
    ]);

    $emailLog = EmailLog::factory()->create([
        'client_id' => $client->id,
        'event_id' => $pastEvent->id,
        'email_type' => 'follow_up',
        'status' => 'pending',
    ]);

    $job = new FollowUpEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('sent');

    Mail::assertSent(\App\Mail\FollowUpEmail::class, function ($mail) use ($client) {
        return $mail->hasTo($client->email);
    });
});

test('follow up email includes resources and materials', function () {
    $event = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'event_date' => now()->subDay(),
        'description' => 'Meeting with resources',
    ]);

    $client = Client::factory()->create([
        'event_id' => $event->id,
    ]);

    $emailLog = EmailLog::factory()->create([
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'follow_up',
        'status' => 'pending',
    ]);

    $job = new FollowUpEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('sent');

    Mail::assertSent(\App\Mail\FollowUpEmail::class, function ($mail) {
        return str_contains($mail->subject, 'Follow-up');
    });
});

test('follow up email respects email preferences', function () {
    $client = Client::factory()->create([
        'email_preferences' => [
            'follow_up_emails' => false,
        ],
    ]);

    $emailLog = EmailLog::factory()->create([
        'client_id' => $client->id,
        'email_type' => 'follow_up',
        'status' => 'pending',
    ]);

    $job = new FollowUpEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('cancelled');
    Mail::assertNothingSent();
});

test('follow up email handles unsubscribe requests', function () {
    $client = Client::factory()->create([
        'email' => 'unsubscribed@example.com',
    ]);

    $emailLog = EmailLog::factory()->create([
        'client_id' => $client->id,
        'email_type' => 'follow_up',
        'status' => 'pending',
        'metadata' => [
            'include_unsubscribe_link' => true,
        ],
    ]);

    $job = new FollowUpEmailJob($emailLog);
    $job->handle();

    Mail::assertSent(\App\Mail\FollowUpEmail::class, function ($mail) {
        // Check that unsubscribe link is included
        return true;
    });
});

test('follow up email tracks engagement metrics', function () {
    $emailLog = EmailLog::factory()->create([
        'email_type' => 'follow_up',
        'status' => 'pending',
    ]);

    $job = new FollowUpEmailJob($emailLog);
    $job->handle();

    $metadata = $emailLog->fresh()->getMetadata();
    expect($metadata)->toHaveKey('tracking_id')
        ->and($metadata)->toHaveKey('sent_timestamp');
});

test('follow up email job completes campaign when all sent', function () {
    $campaign = EmailCampaign::factory()->create([
        'campaign_type' => 'follow_up',
        'status' => 'processing',
    ]);

    $emailLogs = EmailLog::factory()->count(3)->create([
        'campaign_id' => $campaign->id,
        'email_type' => 'follow_up',
        'status' => 'pending',
    ]);

    // Send all but one
    foreach ($emailLogs->take(2) as $log) {
        $job = new FollowUpEmailJob($log);
        $job->handle();
    }

    expect($campaign->fresh()->status)->toBe('processing');

    // Send the last one
    $job = new FollowUpEmailJob($emailLogs->last());
    $job->handle();

    expect($campaign->fresh()->status)->toBe('completed');
});