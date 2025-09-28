<?php

use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Models\Event;
use App\Models\Client;
use App\Services\EmailAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new EmailAnalyticsService();
});

test('tracks email sent successfully', function () {
    $event = Event::factory()->create();
    $client = Client::factory()->create(['event_id' => $event->id]);

    $emailLog = $this->service->trackEmailSent([
        'event_id' => $event->id,
        'client_id' => $client->id,
        'email_type' => 'reminder',
        'recipient_email' => $client->email,
        'subject' => 'Test Email',
        'metadata' => ['test' => 'data'],
    ]);

    expect($emailLog)->toBeInstanceOf(EmailLog::class)
        ->and($emailLog->event_id)->toBe($event->id)
        ->and($emailLog->client_id)->toBe($client->id)
        ->and($emailLog->status)->toBe('sent')
        ->and($emailLog->sent_at)->not->toBeNull();
});

test('tracks email delivery status', function () {
    $emailLog = EmailLog::factory()->create(['status' => 'sent']);

    $this->service->trackDelivery($emailLog, 'delivered', ['smtp_id' => '123']);

    $emailLog->refresh();

    expect($emailLog->status)->toBe('delivered')
        ->and($emailLog->delivered_at)->not->toBeNull()
        ->and($emailLog->metadata)->toHaveKey('smtp_id')
        ->and($emailLog->metadata['smtp_id'])->toBe('123');
});

test('tracks email opens correctly', function () {
    $emailLog = EmailLog::factory()->create(['opened_at' => null, 'open_count' => 0]);

    // First open
    $this->service->trackOpen($emailLog);
    $emailLog->refresh();

    expect($emailLog->opened_at)->not->toBeNull()
        ->and($emailLog->open_count)->toBe(1);

    // Second open
    $this->service->trackOpen($emailLog);
    $emailLog->refresh();

    expect($emailLog->open_count)->toBe(2);
});

test('tracks email clicks with URL tracking', function () {
    $emailLog = EmailLog::factory()->create([
        'clicked_at' => null,
        'click_count' => 0,
        'metadata' => [],
    ]);

    $url = 'https://example.com/test';

    $this->service->trackClick($emailLog, $url);
    $emailLog->refresh();

    expect($emailLog->clicked_at)->not->toBeNull()
        ->and($emailLog->click_count)->toBe(1)
        ->and($emailLog->metadata['clicked_urls'])->toContain($url);

    // Click same URL again
    $this->service->trackClick($emailLog, $url);
    $emailLog->refresh();

    expect($emailLog->click_count)->toBe(2)
        ->and(count($emailLog->metadata['clicked_urls']))->toBe(1);

    // Click different URL
    $newUrl = 'https://example.com/other';
    $this->service->trackClick($emailLog, $newUrl);
    $emailLog->refresh();

    expect($emailLog->click_count)->toBe(3)
        ->and($emailLog->metadata['clicked_urls'])->toContain($newUrl)
        ->and(count($emailLog->metadata['clicked_urls']))->toBe(2);
});

test('calculates event statistics correctly', function () {
    $event = Event::factory()->create();

    // Create various email logs
    EmailLog::factory()->count(5)->create([
        'event_id' => $event->id,
        'status' => 'delivered',
        'opened_at' => now(),
        'open_count' => 1,
    ]);

    EmailLog::factory()->count(3)->create([
        'event_id' => $event->id,
        'status' => 'delivered',
        'opened_at' => now(),
        'clicked_at' => now(),
        'open_count' => 2,
        'click_count' => 1,
    ]);

    EmailLog::factory()->count(2)->create([
        'event_id' => $event->id,
        'status' => 'failed',
    ]);

    $stats = $this->service->getEventStatistics($event);

    expect($stats['total_sent'])->toBe(10)
        ->and($stats['delivered'])->toBe(8)
        ->and($stats['failed'])->toBe(2)
        ->and($stats['opened'])->toBe(8)
        ->and($stats['clicked'])->toBe(3)
        ->and($stats['open_rate'])->toBe(80.0)
        ->and($stats['click_rate'])->toBe(30.0)
        ->and($stats['delivery_rate'])->toBe(80.0);
});

test('calculates campaign statistics', function () {
    $event = Event::factory()->create();
    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'reminder_5day',
    ]);

    EmailLog::factory()->count(5)->create([
        'event_id' => $event->id,
        'email_type' => 'reminder',
        'status' => 'delivered',
        'opened_at' => now(),
    ]);

    EmailLog::factory()->count(2)->create([
        'event_id' => $event->id,
        'email_type' => 'reminder',
        'status' => 'failed',
    ]);

    $stats = $this->service->getCampaignStatistics($campaign);

    expect($stats['total_recipients'])->toBe(7)
        ->and($stats['delivered'])->toBe(5)
        ->and($stats['failed'])->toBe(2)
        ->and($stats['opened'])->toBe(5)
        ->and($stats['metrics']['delivery_rate'])->toBe(round(5/7 * 100, 2));
});

test('calculates participant engagement score', function () {
    $client = Client::factory()->create();

    // Create email logs with varying engagement
    EmailLog::factory()->count(3)->create([
        'client_id' => $client->id,
        'opened_at' => now(),
        'clicked_at' => now(),
        'sent_at' => now()->subDays(5),
    ]);

    EmailLog::factory()->count(2)->create([
        'client_id' => $client->id,
        'opened_at' => now(),
        'sent_at' => now()->subDays(10),
    ]);

    EmailLog::factory()->count(5)->create([
        'client_id' => $client->id,
        'opened_at' => null,
        'sent_at' => now()->subDays(40),
    ]);

    // Create logs for a different client to ensure filtering works
    EmailLog::factory()->count(4)->create();

    $engagement = $this->service->getParticipantEngagement($client);

    // Get actual count for this specific client
    $actualCount = EmailLog::where('client_id', $client->id)->count();

    expect($engagement['participant']['id'])->toBe($client->id)
        ->and($engagement['summary']['total_received'])->toBe($actualCount)
        ->and($engagement['summary']['opened'])->toBeGreaterThanOrEqual(5)
        ->and($engagement['summary']['clicked'])->toBeGreaterThanOrEqual(3)
        ->and($engagement['summary']['engagement_score'])->toBeGreaterThan(0);
});

test('generates global statistics for date range', function () {
    // Create logs across different dates
    EmailLog::factory()->count(5)->create([
        'sent_at' => now()->subDays(5),
        'status' => 'delivered',
        'opened_at' => now()->subDays(4),
    ]);

    EmailLog::factory()->count(3)->create([
        'sent_at' => now()->subDays(10),
        'status' => 'delivered',
        'clicked_at' => now()->subDays(9),
    ]);

    EmailLog::factory()->count(2)->create([
        'sent_at' => now()->subDays(35), // Outside 30-day range
        'status' => 'delivered',
    ]);

    $stats = $this->service->getGlobalStatistics(
        now()->subDays(30),
        now()
    );

    expect($stats['summary']['total_sent'])->toBe(8)
        ->and($stats['summary']['delivered'])->toBe(8)
        ->and($stats['summary']['opened'])->toBe(5)
        ->and($stats['rates']['delivery_rate'])->toBe(100.0);
});

test('generates analytics report with filters', function () {
    $event = Event::factory()->create();

    EmailLog::factory()->count(5)->create([
        'event_id' => $event->id,
        'email_type' => 'reminder',
        'sent_at' => now()->subDays(5),
        'status' => 'delivered',
    ]);

    EmailLog::factory()->count(3)->create([
        'event_id' => $event->id,
        'email_type' => 'follow_up',
        'sent_at' => now()->subDays(3),
        'status' => 'delivered',
    ]);

    $report = $this->service->generateReport([
        'start_date' => now()->subWeek(),
        'end_date' => now(),
        'event_id' => $event->id,
        'email_type' => 'reminder',
    ]);

    expect($report['filters']['event_id'])->toBe($event->id)
        ->and($report['filters']['email_type'])->toBe('reminder')
        ->and($report['statistics']['total_sent'])->toBe(5);
});

test('calculates average open time correctly', function () {
    $sentAt = now()->subHours(2);

    EmailLog::factory()->create([
        'sent_at' => $sentAt,
        'opened_at' => $sentAt->copy()->addMinutes(30),
    ]);

    EmailLog::factory()->create([
        'sent_at' => $sentAt,
        'opened_at' => $sentAt->copy()->addMinutes(45),
    ]);

    EmailLog::factory()->create([
        'sent_at' => $sentAt,
        'opened_at' => null,
    ]);

    $report = $this->service->generateReport();
    $avgTime = $report['statistics']['avg_open_time'];

    expect($avgTime)->not->toBeNull()
        ->and($avgTime)->toContain('minutes');
});

test('gets daily breakdown of email activity', function () {
    $today = now();
    $yesterday = now()->subDay();

    EmailLog::factory()->count(5)->create([
        'sent_at' => $today,
        'status' => 'delivered',
        'opened_at' => $today,
    ]);

    EmailLog::factory()->count(3)->create([
        'sent_at' => $yesterday,
        'status' => 'delivered',
        'opened_at' => $yesterday,
    ]);

    $report = $this->service->generateReport();
    $breakdown = $report['daily_breakdown'];

    expect(count($breakdown))->toBe(2);

    // Find the entries for each day
    $todayEntry = collect($breakdown)->firstWhere('date', $today->format('Y-m-d'));
    $yesterdayEntry = collect($breakdown)->firstWhere('date', $yesterday->format('Y-m-d'));

    expect($todayEntry['sent'])->toBe(5)
        ->and($yesterdayEntry['sent'])->toBe(3);
});

test('gets hourly distribution of opens', function () {
    // Create opens at specific hours
    EmailLog::factory()->count(3)->create([
        'sent_at' => now()->subHour(),
        'opened_at' => now()->setTime(9, 0),
    ]);

    EmailLog::factory()->count(5)->create([
        'sent_at' => now()->subHour(),
        'opened_at' => now()->setTime(14, 0),
    ]);

    EmailLog::factory()->count(2)->create([
        'sent_at' => now()->subHour(),
        'opened_at' => now()->setTime(20, 0),
    ]);

    $report = $this->service->generateReport();
    $distribution = $report['hourly_distribution'];

    expect($distribution[9])->toBe(3)
        ->and($distribution[14])->toBe(5)
        ->and($distribution[20])->toBe(2)
        ->and(array_sum($distribution))->toBe(10);
});

test('identifies top performing emails', function () {
    EmailLog::factory()->create([
        'subject' => 'Top Performer',
        'opened_at' => now(),
        'open_count' => 10,
        'click_count' => 5,
    ]);

    EmailLog::factory()->create([
        'subject' => 'Average Performer',
        'opened_at' => now(),
        'open_count' => 5,
        'click_count' => 2,
    ]);

    EmailLog::factory()->create([
        'subject' => 'Poor Performer',
        'opened_at' => null,
        'open_count' => 0,
        'click_count' => 0,
    ]);

    $stats = $this->service->getGlobalStatistics();
    $topPerformers = $stats['top_performing'];

    expect(count($topPerformers))->toBeGreaterThan(0)
        ->and($topPerformers[0]['subject'])->toBe('Top Performer')
        ->and($topPerformers[0]['open_count'])->toBe(10);
});

test('clears cache for specific event', function () {
    $event = Event::factory()->create();

    // Generate cache by calling statistics
    $this->service->getEventStatistics($event);

    // Verify cache exists
    $cacheKey = "email_stats_event_{$event->id}";
    expect(Cache::has($cacheKey))->toBeTrue();

    // Clear cache
    $this->service->clearCache($event);

    // Verify cache is cleared
    expect(Cache::has($cacheKey))->toBeFalse();
});

test('handles empty data gracefully', function () {
    $event = Event::factory()->create();

    $stats = $this->service->getEventStatistics($event);

    expect($stats['total_sent'])->toBe(0)
        ->and($stats['open_rate'])->toBe(0)
        ->and($stats['click_rate'])->toBe(0)
        ->and($stats['delivery_rate'])->toBe(0);
});

test('maps campaign types to email types correctly', function () {
    $event = Event::factory()->create();

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'reminder_5day',
    ]);

    EmailLog::factory()->create([
        'event_id' => $event->id,
        'email_type' => 'reminder',
    ]);

    $stats = $this->service->getCampaignStatistics($campaign);

    expect($stats['total_recipients'])->toBe(1);
});