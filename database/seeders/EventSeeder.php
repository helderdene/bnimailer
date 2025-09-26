<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Client;
use App\Services\EventService;
use App\Services\ParticipantService;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);

        // Create upcoming events
        $upcomingEvents = [
            [
                'name' => 'Weekly Team Sync - Q4 Planning',
                'description' => 'Quarterly planning session for Q4 objectives and key results',
                'event_date' => Carbon::now()->next('Tuesday'),
                'event_time' => '14:00:00',
                'timezone' => 'America/New_York',
                'meeting_link' => 'https://zoom.us/j/123456789',
                'max_participants' => 50,
                'participants' => 23,
            ],
            [
                'name' => 'Product Demo & Training',
                'description' => 'Live demonstration of new product features and training session',
                'event_date' => Carbon::now()->next('Tuesday')->addWeek(),
                'event_time' => '10:00:00',
                'timezone' => 'America/Chicago',
                'meeting_link' => 'https://zoom.us/j/987654321',
                'max_participants' => 100,
                'participants' => 67,
            ],
            [
                'name' => 'Customer Success Workshop',
                'description' => 'Best practices for customer success management',
                'event_date' => Carbon::now()->next('Tuesday')->addWeeks(2),
                'event_time' => '15:00:00',
                'timezone' => 'America/Los_Angeles',
                'meeting_link' => 'https://teams.microsoft.com/meet/workshop2024',
                'max_participants' => 30,
                'participants' => 12,
            ],
        ];

        foreach ($upcomingEvents as $eventData) {
            $participants = $eventData['participants'];
            unset($eventData['participants']);

            $event = Event::create(array_merge($eventData, [
                'status' => 'active',
                'attendance_updated' => false,
            ]));

            // Add some participants
            for ($i = 0; $i < $participants; $i++) {
                $client = Client::create([
                    'name' => fake()->name(),
                    'email' => fake()->unique()->safeEmail(),
                    'event_id' => $event->id,
                    'registration_date' => fake()->dateTimeBetween('-2 weeks', 'now'),
                    'attendance_status' => 'pending',
                    'notes' => fake()->optional(0.3)->sentence(),
                ]);

                // Schedule email campaigns
                $eventService->scheduleClientEmails($client);
            }

            // Log some activities
            $event->logActivity('created', ['created_by' => 1]);
            $event->logActivity('client_registered', [
                'count' => $participants,
                'period' => 'initial_batch'
            ]);
        }

        // Create a past event with attendance data
        $pastEvent = Event::create([
            'name' => 'Annual Strategy Meeting 2024',
            'description' => 'Company-wide annual strategy and vision alignment',
            'event_date' => Carbon::now()->subWeeks(2)->startOfWeek()->addDay(), // Previous Tuesday
            'event_time' => '09:00:00',
            'timezone' => 'America/New_York',
            'meeting_link' => 'https://zoom.us/j/111222333',
            'status' => 'completed',
            'attendance_updated' => true,
            'attendance_updated_at' => Carbon::now()->subWeeks(2)->startOfWeek()->addDays(2),
            'max_participants' => 200,
        ]);

        // Add participants with attendance data
        $attendees = [];
        $noShows = [];

        for ($i = 0; $i < 150; $i++) {
            $attendanceStatus = fake()->randomElement(['attended', 'attended', 'attended', 'did_not_attend']); // 75% attendance rate

            $client = Client::create([
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
                'event_id' => $pastEvent->id,
                'registration_date' => fake()->dateTimeBetween('-4 weeks', '-2 weeks'),
                'attendance_status' => $attendanceStatus,
            ]);

            // Schedule email campaigns
            $eventService->scheduleClientEmails($client);

            if ($attendanceStatus === 'attended') {
                $attendees[] = $client->id;
            } else {
                $noShows[] = $client->id;
            }

            // Mark some emails as sent
            $client->emailJobs()
                ->whereIn('email_type', ['welcome', 'reminder'])
                ->update(['status' => 'sent', 'sent_at' => now()]);
        }

        // Process post-event emails
        $eventService->processPostEventEmails($pastEvent);

        // Create a cancelled event
        $cancelledEvent = Event::create([
            'name' => 'Technical Deep Dive Session',
            'description' => 'Deep dive into technical architecture - CANCELLED',
            'event_date' => Carbon::now()->addWeeks(3)->next('Tuesday'),
            'event_time' => '13:00:00',
            'timezone' => 'America/Denver',
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            'status' => 'cancelled',
            'attendance_updated' => false,
        ]);

        // Add a few registrations before cancellation
        for ($i = 0; $i < 5; $i++) {
            $client = Client::create([
                'name' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
                'event_id' => $cancelledEvent->id,
                'registration_date' => fake()->dateTimeBetween('-1 week', 'now'),
                'attendance_status' => 'pending',
            ]);

            $eventService->scheduleClientEmails($client);
        }

        // Cancel the event and its emails
        $eventService->cancelEventEmails($cancelledEvent);

        $this->command->info('Events seeded successfully with sample data!');
    }
}