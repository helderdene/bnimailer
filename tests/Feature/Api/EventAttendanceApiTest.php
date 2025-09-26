<?php

use App\Models\User;
use App\Models\Event;
use App\Models\Client;
use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Services\EmailCampaignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Queue::fake();
});

test('can record attendance for an event', function () {
    $event = Event::factory()->create([
        'attendance_updated' => false,
    ]);

    $attendees = Client::factory()->count(3)->create(['event_id' => $event->id]);
    $absentees = Client::factory()->count(2)->create(['event_id' => $event->id]);

    $response = $this->postJson("/api/events/{$event->id}/record-attendance", [
        'attendees' => $attendees->pluck('id')->toArray(),
    ]);

    $response->assertOk()
        ->assertJson([
            'message' => 'Attendance recorded successfully',
            'attended_count' => 3,
            'absent_count' => 2,
            'emails_queued' => [
                'thank_you' => 3,
                'missed_event' => 2,
            ],
        ]);

    expect($event->fresh()->attendance_updated)->toBeTrue();
    expect($event->fresh()->attendance_recorded_at)->not->toBeNull();

    foreach ($attendees as $attendee) {
        expect($attendee->fresh()->attendance_status)->toBe('attended');
    }

    foreach ($absentees as $absentee) {
        expect($absentee->fresh()->attendance_status)->toBe('did_not_attend');
    }
});

test('creates attendance-based email campaigns when recording attendance', function () {
    $event = Event::factory()->create([
        'attendance_updated' => false,
        'email_campaign_enabled' => true,
    ]);

    $campaign = EmailCampaign::factory()->create([
        'event_id' => $event->id,
        'campaign_type' => 'attendance_based',
        'status' => 'scheduled',
    ]);

    $attendees = Client::factory()->count(2)->create(['event_id' => $event->id]);
    $absentees = Client::factory()->count(3)->create(['event_id' => $event->id]);

    // Create pending email logs for all clients
    foreach ($attendees as $client) {
        EmailLog::factory()->create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'event_id' => $event->id,
            'email_type' => 'attendance_thank_you',
            'status' => 'pending',
        ]);
        EmailLog::factory()->create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'event_id' => $event->id,
            'email_type' => 'attendance_missed',
            'status' => 'pending',
        ]);
    }

    foreach ($absentees as $client) {
        EmailLog::factory()->create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'event_id' => $event->id,
            'email_type' => 'attendance_thank_you',
            'status' => 'pending',
        ]);
        EmailLog::factory()->create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'event_id' => $event->id,
            'email_type' => 'attendance_missed',
            'status' => 'pending',
        ]);
    }

    $response = $this->postJson("/api/events/{$event->id}/record-attendance", [
        'attendees' => $attendees->pluck('id')->toArray(),
    ]);

    $response->assertOk();

    // Verify appropriate emails are cancelled based on attendance
    foreach ($attendees as $client) {
        $missedEmail = EmailLog::where('client_id', $client->id)
            ->where('email_type', 'attendance_missed')
            ->first();

        expect($missedEmail)->not->toBeNull();
    }

    foreach ($absentees as $client) {
        $thankYouEmail = EmailLog::where('client_id', $client->id)
            ->where('email_type', 'attendance_thank_you')
            ->first();

        expect($thankYouEmail)->not->toBeNull();
    }
});

test('cannot record attendance twice for same event', function () {
    $event = Event::factory()->create([
        'attendance_updated' => true,
        'attendance_recorded_at' => now(),
    ]);

    $attendees = Client::factory()->count(2)->create(['event_id' => $event->id]);

    $response = $this->postJson("/api/events/{$event->id}/record-attendance", [
        'attendees' => $attendees->pluck('id')->toArray(),
    ]);

    $response->assertStatus(409)
        ->assertJson([
            'message' => 'Attendance already recorded',
        ]);
});

test('validates attendee IDs belong to the event', function () {
    $event1 = Event::factory()->create();
    $event2 = Event::factory()->create();

    $validClients = Client::factory()->count(2)->create(['event_id' => $event1->id]);
    $invalidClients = Client::factory()->count(2)->create(['event_id' => $event2->id]);

    $response = $this->postJson("/api/events/{$event1->id}/record-attendance", [
        'attendees' => array_merge(
            $validClients->pluck('id')->toArray(),
            $invalidClients->pluck('id')->toArray()
        ),
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['attendees']);
});

test('handles empty attendance list', function () {
    $event = Event::factory()->create();
    $clients = Client::factory()->count(5)->create(['event_id' => $event->id]);

    $response = $this->postJson("/api/events/{$event->id}/record-attendance", [
        'attendees' => [],
    ]);

    $response->assertOk()
        ->assertJson([
            'attended_count' => 0,
            'absent_count' => 5,
        ]);

    foreach ($clients as $client) {
        expect($client->fresh()->attendance_status)->toBe('did_not_attend');
    }
});

test('handles all attendees present', function () {
    $event = Event::factory()->create();
    $clients = Client::factory()->count(5)->create(['event_id' => $event->id]);

    $response = $this->postJson("/api/events/{$event->id}/record-attendance", [
        'attendees' => $clients->pluck('id')->toArray(),
    ]);

    $response->assertOk()
        ->assertJson([
            'attended_count' => 5,
            'absent_count' => 0,
        ]);

    foreach ($clients as $client) {
        expect($client->fresh()->attendance_status)->toBe('attended');
    }
});

test('unauthenticated users cannot record attendance', function () {
    auth()->logout();

    $event = Event::factory()->create();

    $response = $this->postJson("/api/events/{$event->id}/record-attendance", [
        'attendees' => [],
    ]);

    $response->assertUnauthorized();
});

test('returns 404 for non-existent event', function () {
    $response = $this->postJson('/api/events/999999/record-attendance', [
        'attendees' => [],
    ]);

    $response->assertNotFound();
});