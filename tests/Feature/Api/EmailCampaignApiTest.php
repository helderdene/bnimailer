<?php

use App\Models\User;
use App\Models\Event;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('can list email campaigns with pagination', function () {
    $event = Event::factory()->create();
    EmailCampaign::factory()->count(30)->create(['event_id' => $event->id]);

    $response = $this->getJson('/api/email-campaigns');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'event_id',
                    'campaign_type',
                    'status',
                    'scheduled_at',
                    'processed_at',
                    'event',
                    'email_count',
                    'emails_sent',
                ],
            ],
            'links',
            'current_page',
            'total',
        ])
        ->assertJsonCount(25, 'data'); // Default per_page is 25
});

test('can filter email campaigns by status', function () {
    EmailCampaign::factory()->count(5)->create(['status' => 'scheduled']);
    EmailCampaign::factory()->count(3)->create(['status' => 'completed']);

    $response = $this->getJson('/api/email-campaigns?status=scheduled');

    $response->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.status', 'scheduled');
});

test('can filter email campaigns by event', function () {
    $event1 = Event::factory()->create();
    $event2 = Event::factory()->create();

    EmailCampaign::factory()->count(3)->create(['event_id' => $event1->id]);
    EmailCampaign::factory()->count(2)->create(['event_id' => $event2->id]);

    $response = $this->getJson("/api/email-campaigns?event_id={$event1->id}");

    $response->assertOk()
        ->assertJsonCount(3, 'data');
});

test('can filter email campaigns by date range', function () {
    EmailCampaign::factory()->create([
        'scheduled_at' => now()->subDays(5),
    ]);
    EmailCampaign::factory()->create([
        'scheduled_at' => now(),
    ]);
    EmailCampaign::factory()->create([
        'scheduled_at' => now()->addDays(5),
    ]);

    $response = $this->getJson('/api/email-campaigns?' . http_build_query([
        'date_from' => now()->subDays(2)->toISOString(),
        'date_to' => now()->addDays(2)->toISOString(),
    ]));

    $response->assertOk()
        ->assertJsonCount(1, 'data');
});

test('can manually process a scheduled campaign', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'scheduled']);

    EmailLog::factory()->count(5)->create([
        'campaign_id' => $campaign->id,
        'status' => 'pending',
    ]);

    $response = $this->postJson("/api/email-campaigns/{$campaign->id}/process");

    $response->assertOk()
        ->assertJson([
            'message' => 'Campaign processing initiated',
            'campaign_id' => $campaign->id,
            'emails_queued' => 5,
        ]);

    expect($campaign->fresh()->status)->toBe('processing');
});

test('cannot process already completed campaign', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'completed']);

    $response = $this->postJson("/api/email-campaigns/{$campaign->id}/process");

    $response->assertStatus(409)
        ->assertJson([
            'message' => 'Campaign already processed or in processing',
        ]);
});

test('can preview campaign email content', function () {
    $campaign = EmailCampaign::factory()->create([
        'campaign_type' => 'reminder_5day',
    ]);

    $client = Client::factory()->create();

    $response = $this->getJson("/api/email-campaigns/{$campaign->id}/preview?client_id={$client->id}");

    $response->assertOk()
        ->assertJsonStructure([
            'campaign_id',
            'campaign_type',
            'preview' => [
                'subject',
                'html_content',
                'text_content',
                'recipient_count',
            ],
        ]);
});

test('can delete scheduled campaign', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'scheduled']);

    EmailLog::factory()->count(3)->create([
        'campaign_id' => $campaign->id,
        'status' => 'pending',
    ]);

    $response = $this->deleteJson("/api/email-campaigns/{$campaign->id}");

    $response->assertOk()
        ->assertJson([
            'message' => 'Campaign cancelled successfully',
            'campaign_id' => $campaign->id,
        ]);

    expect($campaign->fresh()->status)->toBe('cancelled');
    expect(EmailLog::where('campaign_id', $campaign->id)->where('status', 'pending')->count())->toBe(0);
});

test('cannot delete already processed campaign', function () {
    $campaign = EmailCampaign::factory()->create(['status' => 'completed']);

    $response = $this->deleteJson("/api/email-campaigns/{$campaign->id}");

    $response->assertStatus(409)
        ->assertJson([
            'message' => 'Campaign already processed or processing',
        ]);
});

test('unauthenticated users cannot access email campaigns', function () {
    auth()->logout();

    $response = $this->getJson('/api/email-campaigns');

    $response->assertUnauthorized();
});