<?php

use App\Models\User;
use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Models\Client;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('can list email logs with pagination', function () {
    EmailLog::factory()->count(30)->create();

    $response = $this->getJson('/api/email-logs');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'campaign_id',
                    'client_id',
                    'event_id',
                    'email_type',
                    'recipient_email',
                    'subject',
                    'status',
                    'sent_at',
                    'client',
                ],
            ],
            'total_sent',
            'total_failed',
            'total_pending',
        ]);
});

test('can filter email logs by client', function () {
    $client1 = Client::factory()->create();
    $client2 = Client::factory()->create();

    EmailLog::factory()->count(5)->create(['client_id' => $client1->id]);
    EmailLog::factory()->count(3)->create(['client_id' => $client2->id]);

    $response = $this->getJson("/api/email-logs?client_id={$client1->id}");

    $response->assertOk()
        ->assertJsonCount(5, 'data');
});

test('can filter email logs by event', function () {
    $event1 = Event::factory()->create();
    $event2 = Event::factory()->create();

    EmailLog::factory()->count(4)->create(['event_id' => $event1->id]);
    EmailLog::factory()->count(2)->create(['event_id' => $event2->id]);

    $response = $this->getJson("/api/email-logs?event_id={$event1->id}");

    $response->assertOk()
        ->assertJsonCount(4, 'data');
});

test('can filter email logs by type', function () {
    EmailLog::factory()->count(3)->create(['email_type' => 'reminder_5day']);
    EmailLog::factory()->count(2)->create(['email_type' => 'reminder_1day']);
    EmailLog::factory()->count(4)->create(['email_type' => 'follow_up']);

    $response = $this->getJson('/api/email-logs?email_type=reminder_5day');

    $response->assertOk()
        ->assertJsonCount(3, 'data');
});

test('can filter email logs by status', function () {
    EmailLog::factory()->count(5)->create(['status' => 'sent']);
    EmailLog::factory()->count(2)->create(['status' => 'failed']);
    EmailLog::factory()->count(3)->create(['status' => 'pending']);

    $response = $this->getJson('/api/email-logs?status=sent');

    $response->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('total_sent', 5);
});

test('can filter email logs by date range', function () {
    EmailLog::factory()->create([
        'created_at' => now()->subDays(10),
    ]);
    EmailLog::factory()->create([
        'created_at' => now()->subDays(3),
    ]);
    EmailLog::factory()->create([
        'created_at' => now(),
    ]);

    $response = $this->getJson('/api/email-logs?' . http_build_query([
        'date_from' => now()->subDays(5)->toISOString(),
        'date_to' => now()->toISOString(),
    ]));

    $response->assertOk()
        ->assertJsonCount(2, 'data');
});

test('response includes delivery statistics in meta', function () {
    EmailLog::factory()->count(10)->create(['status' => 'sent']);
    EmailLog::factory()->count(3)->create(['status' => 'failed']);
    EmailLog::factory()->count(5)->create(['status' => 'pending']);

    $response = $this->getJson('/api/email-logs');

    $response->assertOk()
        ->assertJsonPath('total_sent', 10)
        ->assertJsonPath('total_failed', 3)
        ->assertJsonPath('total_pending', 5);
});

test('can paginate email logs', function () {
    EmailLog::factory()->count(100)->create();

    $response = $this->getJson('/api/email-logs?per_page=10&page=2');

    $response->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('current_page', 2);
});

test('unauthenticated users cannot access email logs', function () {
    auth()->logout();

    $response = $this->getJson('/api/email-logs');

    $response->assertUnauthorized();
});