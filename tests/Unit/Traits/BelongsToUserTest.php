<?php

namespace Tests\Unit\Traits;

use App\Models\Event;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class BelongsToUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_with_belongs_to_user_trait_automatically_scopes_to_authenticated_user()
    {
        // Create two users with events
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // Create events for each user
        $event1 = Event::factory()->create(['user_id' => $user1->id, 'name' => 'User 1 Event']);
        $event2 = Event::factory()->create(['user_id' => $user2->id, 'name' => 'User 2 Event']);

        // Authenticate as user1
        Auth::login($user1);

        // Query should only return user1's events
        $events = Event::all();
        $this->assertCount(1, $events);
        $this->assertEquals($event1->id, $events->first()->id);

        // Authenticate as user2
        Auth::login($user2);

        // Query should only return user2's events
        $events = Event::all();
        $this->assertCount(1, $events);
        $this->assertEquals($event2->id, $events->first()->id);
    }

    public function test_model_without_authenticated_user_returns_no_results()
    {
        // Create a user with an event
        $user = User::factory()->create();
        $event = Event::factory()->create(['user_id' => $user->id]);

        // No authenticated user
        Auth::logout();

        // Query should return no results
        $events = Event::all();
        $this->assertCount(0, $events);
    }

    public function test_with_all_users_scope_bypasses_user_filter()
    {
        // Create two users with events
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Event::factory()->create(['user_id' => $user1->id]);
        Event::factory()->create(['user_id' => $user2->id]);

        // Authenticate as user1
        Auth::login($user1);

        // Normal query returns only user1's events
        $userEvents = Event::all();
        $this->assertCount(1, $userEvents);

        // WithAllUsers scope returns all events
        $allEvents = Event::withAllUsers()->get();
        $this->assertCount(2, $allEvents);
    }

    public function test_creating_model_automatically_assigns_authenticated_user()
    {
        $user = User::factory()->create();
        Auth::login($user);

        // Create event without explicitly setting user_id
        $event = Event::create([
            'name' => 'Auto User Event',
            'event_date' => now()->addDays(7),
            'event_time' => '10:00:00',
            'meeting_link' => 'https://example.com/meeting'
        ]);

        // Should automatically have the authenticated user's id
        $this->assertEquals($user->id, $event->user_id);
    }

    public function test_user_relationship_exists()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create(['user_id' => $user->id]);

        // Test relationship
        $this->assertInstanceOf(User::class, $event->user);
        $this->assertEquals($user->id, $event->user->id);
    }

    public function test_for_user_scope_filters_by_specific_user()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Event::factory()->create(['user_id' => $user1->id, 'name' => 'User 1 Event']);
        Event::factory()->create(['user_id' => $user2->id, 'name' => 'User 2 Event']);

        // Use forUser scope
        $user1Events = Event::forUser($user1)->get();
        $this->assertCount(1, $user1Events);
        $this->assertEquals('User 1 Event', $user1Events->first()->name);

        $user2Events = Event::forUser($user2)->get();
        $this->assertCount(1, $user2Events);
        $this->assertEquals('User 2 Event', $user2Events->first()->name);
    }

    public function test_clients_are_scoped_to_user()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $event1 = Event::factory()->create(['user_id' => $user1->id]);
        $event2 = Event::factory()->create(['user_id' => $user2->id]);

        Client::factory()->create([
            'user_id' => $user1->id,
            'event_id' => $event1->id,
            'email' => 'user1@example.com'
        ]);

        Client::factory()->create([
            'user_id' => $user2->id,
            'event_id' => $event2->id,
            'email' => 'user2@example.com'
        ]);

        // Authenticate as user1
        Auth::login($user1);
        $clients = Client::all();
        $this->assertCount(1, $clients);
        $this->assertEquals('user1@example.com', $clients->first()->email);

        // Authenticate as user2
        Auth::login($user2);
        $clients = Client::all();
        $this->assertCount(1, $clients);
        $this->assertEquals('user2@example.com', $clients->first()->email);
    }
}