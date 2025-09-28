<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventDateSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_event_on_any_day_of_week()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Test creating events on different days of the week
        $days = [
            'Monday' => Carbon::parse('next monday'),
            'Tuesday' => Carbon::parse('next tuesday'),
            'Wednesday' => Carbon::parse('next wednesday'),
            'Thursday' => Carbon::parse('next thursday'),
            'Friday' => Carbon::parse('next friday'),
            'Saturday' => Carbon::parse('next saturday'),
            'Sunday' => Carbon::parse('next sunday'),
        ];

        foreach ($days as $dayName => $date) {
            $event = Event::create([
                'name' => "Test Event on $dayName",
                'event_date' => $date->format('Y-m-d'),
                'event_time' => '14:00:00',
                'timezone' => 'America/New_York',
                'meeting_link' => 'https://zoom.us/j/123456789',
                'description' => "Event scheduled for $dayName",
                'status' => 'active',
                'attendance_updated' => false,
                'is_recurring' => false,
            ]);

            $this->assertNotNull($event);
            $this->assertEquals($date->format('Y-m-d'), $event->event_date->format('Y-m-d'));
            $this->assertEquals($dayName, $event->event_date->format('l'));
        }
    }

    public function test_event_factory_creates_events_on_any_day()
    {
        // Create multiple events using factory
        $events = Event::factory()->count(10)->create();

        // Check that we have events on different days (not just Tuesday)
        $daysOfWeek = $events->map(function ($event) {
            return $event->event_date->dayOfWeek;
        })->unique();

        // We should have events on more than just Tuesday (day 2)
        $this->assertGreaterThan(1, $daysOfWeek->count(), 'Events should be created on multiple days of the week');
    }

    public function test_can_update_event_to_any_day()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $event = Event::factory()->create([
            'event_date' => Carbon::parse('next monday'),
        ]);

        // Update to a different day
        $newDate = Carbon::parse('next friday');
        $event->update([
            'event_date' => $newDate->format('Y-m-d'),
        ]);

        $this->assertEquals($newDate->format('Y-m-d'), $event->fresh()->event_date->format('Y-m-d'));
        $this->assertEquals('Friday', $event->fresh()->event_date->format('l'));
    }
}