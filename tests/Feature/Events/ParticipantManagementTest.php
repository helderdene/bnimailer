<?php

use App\Models\Client;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->event = Event::factory()->create();
    $this->clients = Client::factory()->count(5)->create([
        'event_id' => $this->event->id,
    ]);
});

test('participants page can be rendered', function () {
    $response = $this->get("/events/{$this->event->id}/participants");

    $response->assertStatus(200);
    $response->assertSee('Participants');
    $response->assertSee($this->event->name);
});

test('displays all registered participants', function () {
    Volt::test('events.participants', ['event' => $this->event])
        ->assertSee($this->clients[0]->name)
        ->assertSee($this->clients[0]->email)
        ->assertSee($this->clients[1]->name)
        ->assertSee('5 participants');
});

test('can search participants by name or email', function () {
    $searchClient = Client::factory()->create([
        'name' => 'Unique Name',
        'email' => 'unique@example.com',
        'event_id' => $this->event->id,
    ]);

    Volt::test('events.participants', ['event' => $this->event])
        ->set('search', 'Unique')
        ->assertSee('Unique Name')
        ->assertSee('unique@example.com')
        ->assertDontSee($this->clients[0]->name);
});

test('can filter participants by attendance status', function () {
    $this->clients[0]->markAsAttended();
    $this->clients[1]->markAsDidNotAttend();

    Volt::test('events.participants', ['event' => $this->event])
        ->set('attendanceFilter', 'attended')
        ->assertSee($this->clients[0]->name)
        ->assertDontSee($this->clients[1]->name)
        ->assertDontSee($this->clients[2]->name);
});

test('can update participant attendance inline', function () {
    Volt::test('events.participants', ['event' => $this->event])
        ->call('updateAttendance', $this->clients[0]->id, 'attended')
        ->assertDispatched('attendance-updated');

    $this->clients[0]->refresh();
    expect($this->clients[0]->attendance_status)->toBe('attended');
});

test('can bulk update attendance', function () {
    Volt::test('events.participants', ['event' => $this->event])
        ->set('selectedClients', [
            $this->clients[0]->id,
            $this->clients[1]->id,
        ])
        ->call('bulkUpdateAttendance', 'attended')
        ->assertDispatched('bulk-attendance-updated');

    $this->clients[0]->refresh();
    $this->clients[1]->refresh();

    expect($this->clients[0]->attendance_status)->toBe('attended')
        ->and($this->clients[1]->attendance_status)->toBe('attended');
});

test('can remove participant with confirmation', function () {
    Volt::test('events.participants', ['event' => $this->event])
        ->call('confirmRemove', $this->clients[0]->id)
        ->assertSet('confirmingRemoval', $this->clients[0]->id)
        ->call('removeParticipant')
        ->assertDispatched('participant-removed');

    expect(Client::find($this->clients[0]->id))->toBeNull()
        ->and(Client::withTrashed()->find($this->clients[0]->id))->not->toBeNull();
});

test('can export participants to CSV', function () {
    $response = $this->get("/events/{$this->event->id}/participants/export");

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="participants-'.$this->event->id.'.csv"');

    // Check CSV content
    $content = $response->getContent();
    expect($content)->toContain('Name,Email,Registration Date,Attendance Status,Notes')
        ->toContain($this->clients[0]->name)
        ->toContain($this->clients[0]->email);
});

test('shows email job statistics for each participant', function () {
    // Create email jobs for testing
    $this->clients[0]->createEmailCampaign();

    Volt::test('events.participants', ['event' => $this->event])
        ->assertSee('5 pending'); // 5 email types created
});

test('can edit participant notes inline', function () {
    Volt::test('events.participants', ['event' => $this->event])
        ->call('editNotes', $this->clients[0]->id)
        ->assertSet('editingNotes', $this->clients[0]->id)
        ->set('noteText', 'Updated notes')
        ->call('saveNotes', $this->clients[0]->id)
        ->assertSet('editingNotes', null);

    $this->clients[0]->refresh();
    expect($this->clients[0]->notes)->toBe('Updated notes');
});

test('displays registration date and time', function () {
    Volt::test('events.participants', ['event' => $this->event])
        ->assertSee($this->clients[0]->registration_date->format('M j, Y'));
});

test('shows participant count and capacity', function () {
    $this->event->update(['max_participants' => 10]);

    Volt::test('events.participants', ['event' => $this->event])
        ->assertSee('5 / 10 participants');
});
