<?php

use App\Models\Client;
use App\Models\EmailJob;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->create([
        'name' => 'Test Event',
        'status' => 'active',
    ]);
});

test('registration page can be rendered', function () {
    $response = $this->get("/events/{$this->event->id}/register");

    $response->assertStatus(200);
    $response->assertSee('Register Client');
    $response->assertSee($this->event->name);
});

test('can register client for event', function () {
    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'John Doe')
        ->set('email', 'john@example.com')
        ->call('register')
        ->assertHasNoErrors()
        ->assertDispatched('client-registered');

    // Verify client was created
    $this->assertDatabaseHas('clients', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'event_id' => $this->event->id,
        'attendance_status' => 'pending',
    ]);

    // Verify email jobs were created (5 types)
    $client = Client::where('email', 'john@example.com')->first();
    expect(EmailJob::where('client_id', $client->id)->count())->toBe(5);
});

test('validates duplicate email within same event', function () {
    // Create existing client
    Client::factory()->create([
        'email' => 'existing@example.com',
        'event_id' => $this->event->id,
    ]);

    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Another Person')
        ->set('email', 'existing@example.com')
        ->call('register')
        ->assertHasErrors(['email' => 'unique']);
});

test('allows same email for different events', function () {
    $otherEvent = Event::factory()->create();

    Client::factory()->create([
        'email' => 'shared@example.com',
        'event_id' => $otherEvent->id,
    ]);

    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Shared User')
        ->set('email', 'shared@example.com')
        ->call('register')
        ->assertHasNoErrors();
});

test('validates required fields', function () {
    Volt::test('events.register-client', ['event' => $this->event])
        ->call('register')
        ->assertHasErrors([
            'name' => 'required',
            'email' => 'required',
        ]);
});

test('validates email format', function () {
    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Test User')
        ->set('email', 'invalid-email')
        ->call('register')
        ->assertHasErrors(['email' => 'email']);
});

test('creates correct email jobs with proper dates', function () {
    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Jane Doe')
        ->set('email', 'jane@example.com')
        ->call('register');

    $client = Client::where('email', 'jane@example.com')->first();
    $emailJobs = EmailJob::where('client_id', $client->id)->get();

    // Check all 5 email types are created
    $types = $emailJobs->pluck('email_type')->toArray();
    expect($types)->toContain('welcome', 'reminder', 'success', 'no_show', 'follow_up');

    // Verify scheduled dates
    $dates = $this->event->calculateEmailDates();
    $welcomeJob = $emailJobs->where('email_type', 'welcome')->first();
    expect($welcomeJob->scheduled_date->format('Y-m-d'))->toBe($dates['welcome']);
});

test('shows success message after registration', function () {
    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Success Test')
        ->set('email', 'success@example.com')
        ->call('register')
        ->assertSet('showSuccess', true);
});

test('prevents registration for cancelled event', function () {
    $this->event->update(['status' => 'cancelled']);

    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Late User')
        ->set('email', 'late@example.com')
        ->call('register')
        ->assertHasErrors(['event' => 'cancelled']);
});

test('prevents registration when event is full', function () {
    $this->event->update(['max_participants' => 2]);

    // Fill the event
    Client::factory()->count(2)->create(['event_id' => $this->event->id]);

    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Overflow User')
        ->set('email', 'overflow@example.com')
        ->call('register')
        ->assertHasErrors(['event' => 'full']);
});

test('allows adding notes during registration', function () {
    Volt::test('events.register-client', ['event' => $this->event])
        ->set('name', 'Noted User')
        ->set('email', 'noted@example.com')
        ->set('notes', 'Special dietary requirements')
        ->call('register')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('clients', [
        'email' => 'noted@example.com',
        'notes' => 'Special dietary requirements',
    ]);
});
