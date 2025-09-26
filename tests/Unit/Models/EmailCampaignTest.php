<?php

use App\Models\EmailCampaign;
use App\Models\Event;
use App\Models\EmailLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

uses(RefreshDatabase::class);

test('email campaign can be created with required fields', function () {
    $event = Event::factory()->create();

    $campaign = EmailCampaign::create([
        'event_id' => $event->id,
        'campaign_type' => 'reminder_5day',
        'status' => 'scheduled',
        'scheduled_at' => Carbon::now()->addDays(5),
    ]);

    expect($campaign)->toBeInstanceOf(EmailCampaign::class)
        ->and($campaign->campaign_type)->toBe('reminder_5day')
        ->and($campaign->status)->toBe('scheduled')
        ->and($campaign->event_id)->toBe($event->id);
});

test('email campaign belongs to an event', function () {
    $event = Event::factory()->create();
    $campaign = EmailCampaign::factory()->create(['event_id' => $event->id]);

    expect($campaign->event)->toBeInstanceOf(Event::class)
        ->and($campaign->event->id)->toBe($event->id);
});

test('email campaign has many email logs', function () {
    $campaign = EmailCampaign::factory()->create();
    $logs = EmailLog::factory()->count(10)->create(['campaign_id' => $campaign->id]);

    expect($campaign->emailLogs)->toHaveCount(10)
        ->and($campaign->emailLogs->first())->toBeInstanceOf(EmailLog::class);
});

test('email campaign can track email statistics', function () {
    $campaign = EmailCampaign::factory()->create();

    EmailLog::factory()->count(5)->create([
        'campaign_id' => $campaign->id,
        'status' => 'sent',
    ]);

    EmailLog::factory()->count(2)->create([
        'campaign_id' => $campaign->id,
        'status' => 'failed',
    ]);

    EmailLog::factory()->count(3)->create([
        'campaign_id' => $campaign->id,
        'status' => 'pending',
    ]);

    $stats = $campaign->getStatistics();

    expect($stats['total'])->toBe(10)
        ->and($stats['sent'])->toBe(5)
        ->and($stats['failed'])->toBe(2)
        ->and($stats['pending'])->toBe(3)
        ->and($stats['success_rate'])->toBe(50.0);
});

test('email campaign scope for scheduled campaigns', function () {
    EmailCampaign::factory()->count(3)->create(['status' => 'scheduled']);
    EmailCampaign::factory()->count(2)->create(['status' => 'completed']);
    EmailCampaign::factory()->count(1)->create(['status' => 'failed']);

    $scheduledCampaigns = EmailCampaign::scheduled()->get();

    expect($scheduledCampaigns)->toHaveCount(3)
        ->and($scheduledCampaigns->every(fn($c) => $c->status === 'scheduled'))->toBeTrue();
});

test('email campaign scope for due campaigns', function () {
    EmailCampaign::factory()->create([
        'status' => 'scheduled',
        'scheduled_at' => Carbon::now()->subHours(2),
    ]);

    EmailCampaign::factory()->create([
        'status' => 'scheduled',
        'scheduled_at' => Carbon::now()->addHours(2),
    ]);

    EmailCampaign::factory()->create([
        'status' => 'completed',
        'scheduled_at' => Carbon::now()->subHours(1),
    ]);

    $dueCampaigns = EmailCampaign::due()->get();

    expect($dueCampaigns)->toHaveCount(1)
        ->and($dueCampaigns->first()->scheduled_at->isPast())->toBeTrue();
});

test('email campaign can be marked as processing', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'scheduled']);

    $campaign->markAsProcessing();

    expect($campaign->fresh()->status)->toBe('processing')
        ->and($campaign->fresh()->processed_at)->not->toBeNull();
});

test('email campaign can be marked as completed', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'processing']);

    $campaign->markAsCompleted();

    expect($campaign->fresh()->status)->toBe('completed')
        ->and($campaign->fresh()->processed_at)->not->toBeNull();
});

test('email campaign can be marked as failed', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'processing']);
    $errorMessage = 'Queue connection failed';

    $campaign->markAsFailed($errorMessage);

    expect($campaign->fresh()->status)->toBe('failed')
        ->and($campaign->fresh()->error_message)->toBe($errorMessage);
});

test('email campaign can check if processable', function () {
    $scheduledCampaign = EmailCampaign::factory()->create([
        'status' => 'scheduled',
        'scheduled_at' => Carbon::now()->subHour(),
    ]);

    $futureCampaign = EmailCampaign::factory()->create([
        'status' => 'scheduled',
        'scheduled_at' => Carbon::now()->addHour(),
    ]);

    $completedCampaign = EmailCampaign::factory()->create([
        'status' => 'completed',
        'scheduled_at' => Carbon::now()->subHour(),
    ]);

    expect($scheduledCampaign->isProcessable())->toBeTrue()
        ->and($futureCampaign->isProcessable())->toBeFalse()
        ->and($completedCampaign->isProcessable())->toBeFalse();
});

test('email campaign types are validated', function () {
    $validTypes = ['reminder_5day', 'reminder_1day', 'attendance_based', 'follow_up'];

    foreach ($validTypes as $type) {
        $campaign = EmailCampaign::factory()->make(['campaign_type' => $type]);
        expect($campaign->isValidType())->toBeTrue();
    }

    $invalidCampaign = EmailCampaign::factory()->make(['campaign_type' => 'invalid_type']);
    expect($invalidCampaign->isValidType())->toBeFalse();
});

test('email campaign can cancel scheduled emails', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'scheduled']);
    EmailLog::factory()->count(5)->create([
        'campaign_id' => $campaign->id,
        'status' => 'pending',
    ]);

    $campaign->cancel();

    expect($campaign->fresh()->status)->toBe('cancelled');

    foreach ($campaign->fresh()->emailLogs as $log) {
        expect($log->status)->toBe('cancelled');
    }
});