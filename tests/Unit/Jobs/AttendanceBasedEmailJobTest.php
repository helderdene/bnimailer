<?php

use App\Jobs\Emails\AttendanceBasedEmailJob;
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

test('attendance based email job can be dispatched', function () {
    $emailLog = EmailLog::factory()->create([
        'email_type' => 'attendance_thank_you',
        'status' => 'pending',
    ]);

    AttendanceBasedEmailJob::dispatch($emailLog);

    Queue::assertPushed(AttendanceBasedEmailJob::class, function ($job) use ($emailLog) {
        return $job->emailLog->id === $emailLog->id;
    });
});

test('sends thank you email to attended clients', function () {
    $event = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'attendance_updated' => true,
    ]);

    $client = Client::factory()->create([
        'event_id' => $event->id,
        'email' => 'attended@example.com',
        'attendance_status' => 'attended',
    ]);

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'attendance_based',
    ]);

    $emailLog = EmailLog::factory()->create([
        'campaign_id' => $campaign->id,
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'attendance_thank_you',
        'recipient_email' => $client->email,
        'status' => 'pending',
    ]);

    $job = new AttendanceBasedEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('sent')
        ->and($emailLog->fresh()->sent_at)->not->toBeNull();

    Mail::assertSent(\App\Mail\AttendanceThankYouEmail::class, function ($mail) use ($client) {
        return $mail->hasTo($client->email)
            && str_contains($mail->subject, 'Thank');
    });
});

test('sends missed event email to absent clients', function () {
    $event = Event::factory()->create([
        'name' => 'Weekly Meeting',
        'attendance_updated' => true,
    ]);

    $client = Client::factory()->create([
        'event_id' => $event->id,
        'email' => 'absent@example.com',
        'attendance_status' => 'did_not_attend',
    ]);

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'attendance_based',
    ]);

    $emailLog = EmailLog::factory()->create([
        'campaign_id' => $campaign->id,
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'attendance_missed',
        'recipient_email' => $client->email,
        'status' => 'pending',
    ]);

    $job = new AttendanceBasedEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('sent')
        ->and($emailLog->fresh()->sent_at)->not->toBeNull();

    Mail::assertSent(\App\Mail\AttendanceMissedEmail::class, function ($mail) use ($client) {
        return $mail->hasTo($client->email)
            && str_contains($mail->subject, 'missed');
    });
});

test('attendance email job waits if attendance not recorded', function () {
    $event = Event::factory()->create([
        'attendance_updated' => false,
    ]);

    $client = Client::factory()->create([
        'event_id' => $event->id,
        'attendance_status' => 'pending',
    ]);

    $emailLog = EmailLog::factory()->create([
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'attendance_thank_you',
        'status' => 'pending',
    ]);

    $job = new AttendanceBasedEmailJob($emailLog);

    expect(function () use ($job) {
        $job->handle();
    })->toThrow(\App\Exceptions\AttendanceNotRecordedException::class);

    expect($emailLog->fresh()->status)->toBe('pending');
    Mail::assertNothingSent();
});

test('attendance email job handles mismatched attendance type', function () {
    $event = Event::factory()->create([
        'attendance_updated' => true,
    ]);

    $client = Client::factory()->create([
        'event_id' => $event->id,
        'attendance_status' => 'attended', // Client attended
    ]);

    $emailLog = EmailLog::factory()->create([
        'client_id' => $client->id,
        'event_id' => $event->id,
        'email_type' => 'attendance_missed', // But email is for missed
        'status' => 'pending',
    ]);

    $job = new AttendanceBasedEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('cancelled');
    Mail::assertNothingSent();
});

test('attendance email job respects email preferences', function () {
    $client = Client::factory()->create([
        'email' => 'opted-out@example.com',
        'email_preferences' => [
            'attendance_emails' => false,
        ],
    ]);

    $emailLog = EmailLog::factory()->create([
        'client_id' => $client->id,
        'email_type' => 'attendance_thank_you',
        'status' => 'pending',
    ]);

    $job = new AttendanceBasedEmailJob($emailLog);
    $job->handle();

    expect($emailLog->fresh()->status)->toBe('cancelled');
    Mail::assertNothingSent();
});

test('attendance email job handles batch processing', function () {
    $event = Event::factory()->create([
        'attendance_updated' => true,
    ]);

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'attendance_based',
    ]);

    $attendedClients = Client::factory()->count(3)->create([
        'event_id' => $event->id,
        'attendance_status' => 'attended',
    ]);

    $absentClients = Client::factory()->count(2)->create([
        'event_id' => $event->id,
        'attendance_status' => 'did_not_attend',
    ]);

    $thankYouLogs = [];
    foreach ($attendedClients as $client) {
        $thankYouLogs[] = EmailLog::factory()->create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'event_id' => $event->id,
            'email_type' => 'attendance_thank_you',
            'status' => 'pending',
        ]);
    }

    $missedLogs = [];
    foreach ($absentClients as $client) {
        $missedLogs[] = EmailLog::factory()->create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'event_id' => $event->id,
            'email_type' => 'attendance_missed',
            'status' => 'pending',
        ]);
    }

    foreach ($thankYouLogs as $log) {
        $job = new AttendanceBasedEmailJob($log);
        $job->handle();
    }

    foreach ($missedLogs as $log) {
        $job = new AttendanceBasedEmailJob($log);
        $job->handle();
    }

    Mail::assertSentCount(5);

    $stats = $campaign->fresh()->getStatistics();
    expect($stats['sent'])->toBe(5);
});