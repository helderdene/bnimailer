<?php

use App\Models\User;
use App\Models\Event;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('can access campaign dashboard', function () {
    $response = $this->get('/campaigns');

    $response->assertOk();
    $response->assertSee('Email Campaign Dashboard');
});

test('campaign dashboard shows statistics', function () {
    // Create test data
    EmailCampaign::factory()->count(5)->create(['status' => 'scheduled']);
    EmailCampaign::factory()->count(3)->create(['status' => 'completed']);
    EmailLog::factory()->count(10)->create(['status' => 'sent']);
    EmailLog::factory()->count(2)->create(['status' => 'failed']);

    $response = $this->get('/campaigns');

    $response->assertOk();
    $response->assertSee('Total Campaigns');
    $response->assertSee('8'); // Total campaigns
    $response->assertSee('Scheduled');
    $response->assertSee('5'); // Scheduled campaigns
});

test('can access email logs page', function () {
    $response = $this->get('/campaigns/logs');

    $response->assertOk();
    $response->assertSee('Email Delivery Logs');
});

test('email logs page shows email records', function () {
    $client = Client::factory()->create(['email' => 'test@example.com']);
    EmailLog::factory()->create([
        'client_id' => $client->id,
        'recipient_email' => 'test@example.com',
        'email_type' => 'reminder_5day',
        'status' => 'sent',
    ]);

    $response = $this->get('/campaigns/logs');

    $response->assertOk();
    $response->assertSee('test@example.com');
    $response->assertSee('5-day reminder');
});

test('can access attendance recording page', function () {
    $response = $this->get('/events/attendance');

    $response->assertOk();
    $response->assertSee('Record Event Attendance');
});

test('attendance page shows events ready for attendance', function () {
    $event = Event::factory()->create([
        'name' => 'Past Meeting',
        'event_date' => now()->subDay(),
        'attendance_updated' => false,
    ]);

    $response = $this->get('/events/attendance');

    $response->assertOk();
    $response->assertSee('Past Meeting');
    $response->assertSee('Pending Attendance');
});

test('attendance page does not show future events', function () {
    $futureEvent = Event::factory()->create([
        'name' => 'Future Meeting',
        'event_date' => now()->addWeek(),
        'attendance_updated' => false,
    ]);

    $pastEvent = Event::factory()->create([
        'name' => 'Past Meeting',
        'event_date' => now()->subDay(),
        'attendance_updated' => false,
    ]);

    $response = $this->get('/events/attendance');

    $response->assertOk();
    $response->assertSee('Past Meeting');
    $response->assertDontSee('Future Meeting');
});

test('attendance page does not show events with recorded attendance', function () {
    $recordedEvent = Event::factory()->create([
        'name' => 'Recorded Meeting',
        'event_date' => now()->subDay(),
        'attendance_updated' => true,
    ]);

    $pendingEvent = Event::factory()->create([
        'name' => 'Pending Meeting',
        'event_date' => now()->subDay(),
        'attendance_updated' => false,
    ]);

    $response = $this->get('/events/attendance');

    $response->assertOk();
    $response->assertSee('Pending Meeting');
    $response->assertDontSee('Recorded Meeting');
});

test('unauthenticated users cannot access campaign pages', function () {
    auth()->logout();

    $this->get('/campaigns')->assertRedirect('/login');
    $this->get('/campaigns/logs')->assertRedirect('/login');
    $this->get('/events/attendance')->assertRedirect('/login');
});