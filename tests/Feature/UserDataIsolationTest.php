<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Event;
use App\Models\Client;
use App\Models\EmailJob;
use App\Models\EmailLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_table_has_user_id_column()
    {
        $this->assertTrue(
            Schema::hasColumn('events', 'user_id'),
            'Events table should have user_id column'
        );
    }

    public function test_clients_table_has_user_id_column()
    {
        $this->assertTrue(
            Schema::hasColumn('clients', 'user_id'),
            'Clients table should have user_id column'
        );
    }

    public function test_email_jobs_table_has_user_id_column()
    {
        $this->assertTrue(
            Schema::hasColumn('email_jobs', 'user_id'),
            'Email jobs table should have user_id column'
        );
    }

    public function test_email_logs_table_has_user_id_column()
    {
        $this->assertTrue(
            Schema::hasColumn('email_logs', 'user_id'),
            'Email logs table should have user_id column'
        );
    }

    public function test_email_template_defaults_table_exists()
    {
        $this->assertTrue(
            Schema::hasTable('email_template_defaults'),
            'Email template defaults table should exist'
        );
    }

    public function test_email_templates_table_has_user_id_column()
    {
        $this->assertTrue(
            Schema::hasColumn('email_templates', 'user_id'),
            'Email templates table should have user_id column'
        );
    }

    public function test_cascading_delete_removes_user_events()
    {
        $user = User::factory()->create();

        \DB::table('events')->insert([
            'name' => 'Test Event',
            'event_date' => now()->addDays(7),
            'event_time' => '10:00:00',
            'meeting_link' => 'https://example.com/meeting',
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('events', ['user_id' => $user->id]);

        $user->delete();

        $this->assertDatabaseMissing('events', ['user_id' => $user->id]);
    }

    public function test_cascading_delete_removes_user_clients()
    {
        $user = User::factory()->create();

        // First create an event for the client
        \DB::table('events')->insert([
            'name' => 'Test Event',
            'event_date' => now()->addDays(7),
            'event_time' => '10:00:00',
            'meeting_link' => 'https://example.com/meeting',
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $event_id = \DB::getPdo()->lastInsertId();

        \DB::table('clients')->insert([
            'name' => 'Test Client',
            'email' => 'test@example.com',
            'event_id' => $event_id,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('clients', ['user_id' => $user->id]);

        $user->delete();

        $this->assertDatabaseMissing('clients', ['user_id' => $user->id]);
    }

    public function test_email_templates_reference_defaults()
    {
        $this->assertTrue(
            Schema::hasColumn('email_templates', 'default_template_id'),
            'Email templates should reference default templates'
        );
    }

    public function test_user_can_have_multiple_events()
    {
        $user = User::factory()->create();

        \DB::table('events')->insert([
            [
                'name' => 'Event 1',
                'event_date' => now()->addDays(7),
                'event_time' => '10:00:00',
                'meeting_link' => 'https://example.com/meeting1',
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Event 2',
                'event_date' => now()->addDays(14),
                'event_time' => '10:00:00',
                'meeting_link' => 'https://example.com/meeting2',
                'user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        $count = \DB::table('events')->where('user_id', $user->id)->count();
        $this->assertEquals(2, $count);
    }

    public function test_users_only_see_their_own_events_via_model()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $event1 = Event::factory()->create(['user_id' => $user1->id, 'name' => 'User 1 Event']);
        $event2 = Event::factory()->create(['user_id' => $user2->id, 'name' => 'User 2 Event']);

        // Authenticate as user1
        $this->actingAs($user1);

        // User 1 should only see their event through the model
        $events = Event::all();
        $this->assertCount(1, $events);
        $this->assertEquals('User 1 Event', $events->first()->name);

        // Authenticate as user2
        $this->actingAs($user2);

        // User 2 should only see their event
        $events = Event::all();
        $this->assertCount(1, $events);
        $this->assertEquals('User 2 Event', $events->first()->name);
    }

    public function test_users_only_see_their_own_clients_via_model()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $event1 = Event::factory()->create(['user_id' => $user1->id]);
        $event2 = Event::factory()->create(['user_id' => $user2->id]);

        $client1 = Client::factory()->create([
            'user_id' => $user1->id,
            'event_id' => $event1->id,
            'name' => 'Client of User 1'
        ]);

        $client2 = Client::factory()->create([
            'user_id' => $user2->id,
            'event_id' => $event2->id,
            'name' => 'Client of User 2'
        ]);

        // Authenticate as user1
        $this->actingAs($user1);

        // User 1 should only see their client
        $clients = Client::all();
        $this->assertCount(1, $clients);
        $this->assertEquals('Client of User 1', $clients->first()->name);

        // Authenticate as user2
        $this->actingAs($user2);

        // User 2 should only see their client
        $clients = Client::all();
        $this->assertCount(1, $clients);
        $this->assertEquals('Client of User 2', $clients->first()->name);
    }

    public function test_global_scope_filters_related_models()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $event1 = Event::factory()->create(['user_id' => $user1->id]);
        $event2 = Event::factory()->create(['user_id' => $user2->id]);

        // Create clients for both events
        Client::factory()->count(3)->create([
            'user_id' => $user1->id,
            'event_id' => $event1->id
        ]);

        Client::factory()->count(2)->create([
            'user_id' => $user2->id,
            'event_id' => $event2->id
        ]);

        // Authenticate as user1
        $this->actingAs($user1);

        // Load event with clients
        $event = Event::with('clients')->first();
        $this->assertCount(3, $event->clients);

        // Authenticate as user2
        $this->actingAs($user2);

        // Load event with clients
        $event = Event::with('clients')->first();
        $this->assertCount(2, $event->clients);
    }

    public function test_unauthenticated_access_returns_no_data()
    {
        $user = User::factory()->create();
        Event::factory()->count(5)->create(['user_id' => $user->id]);

        // Without authentication, global scope should return no results
        $events = Event::all();
        $this->assertCount(0, $events);

        $clients = Client::all();
        $this->assertCount(0, $clients);
    }

    public function test_finding_by_id_respects_user_scope()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $event1 = Event::factory()->create(['user_id' => $user1->id]);
        $event2 = Event::factory()->create(['user_id' => $user2->id]);

        // Authenticate as user1
        $this->actingAs($user1);

        // User 1 can find their own event
        $found = Event::find($event1->id);
        $this->assertNotNull($found);

        // User 1 cannot find user 2's event
        $notFound = Event::find($event2->id);
        $this->assertNull($notFound);
    }

    public function test_creating_model_automatically_assigns_user()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $event = Event::create([
            'name' => 'Auto-assigned Event',
            'event_date' => now()->addWeek(),
            'event_time' => '14:00:00',
            'timezone' => 'America/New_York',
            'meeting_link' => 'https://example.com/meeting',
        ]);

        $this->assertEquals($user->id, $event->user_id);
    }

    public function test_email_jobs_respect_user_scope()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $event1 = Event::factory()->create(['user_id' => $user1->id]);
        $event2 = Event::factory()->create(['user_id' => $user2->id]);

        $client1 = Client::factory()->create([
            'user_id' => $user1->id,
            'event_id' => $event1->id
        ]);

        $client2 = Client::factory()->create([
            'user_id' => $user2->id,
            'event_id' => $event2->id
        ]);

        EmailJob::create([
            'user_id' => $user1->id,
            'event_id' => $event1->id,
            'client_id' => $client1->id,
            'email_type' => 'reminder_5day',
            'scheduled_date' => now()->addDays(5),
            'recipient_email' => $client1->email,
            'status' => 'pending'
        ]);

        EmailJob::create([
            'user_id' => $user2->id,
            'event_id' => $event2->id,
            'client_id' => $client2->id,
            'email_type' => 'reminder_1day',
            'scheduled_date' => now()->addDay(),
            'recipient_email' => $client2->email,
            'status' => 'pending'
        ]);

        // Authenticate as user1
        $this->actingAs($user1);

        $jobs = EmailJob::all();
        $this->assertCount(1, $jobs);
        $this->assertEquals('reminder_5day', $jobs->first()->email_type);
    }

    public function test_email_logs_respect_user_scope()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $event1 = Event::factory()->create(['user_id' => $user1->id]);
        $event2 = Event::factory()->create(['user_id' => $user2->id]);

        $client1 = Client::factory()->create([
            'user_id' => $user1->id,
            'event_id' => $event1->id
        ]);

        $client2 = Client::factory()->create([
            'user_id' => $user2->id,
            'event_id' => $event2->id
        ]);

        EmailLog::create([
            'user_id' => $user1->id,
            'event_id' => $event1->id,
            'client_id' => $client1->id,
            'email_type' => 'reminder_5day',
            'recipient_email' => 'user1@example.com',
            'subject' => 'User 1 Email',
            'status' => 'sent'
        ]);

        EmailLog::create([
            'user_id' => $user2->id,
            'event_id' => $event2->id,
            'client_id' => $client2->id,
            'email_type' => 'reminder_1day',
            'recipient_email' => 'user2@example.com',
            'subject' => 'User 2 Email',
            'status' => 'sent'
        ]);

        // Authenticate as user1
        $this->actingAs($user1);

        $logs = EmailLog::all();
        $this->assertCount(1, $logs);
        $this->assertEquals('User 1 Email', $logs->first()->subject);
    }
}