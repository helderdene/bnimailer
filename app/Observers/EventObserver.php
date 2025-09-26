<?php

namespace App\Observers;

use App\Models\Event;
use App\Models\EmailCampaign;
use Carbon\Carbon;

class EventObserver
{
    /**
     * Handle the Event "created" event.
     */
    public function created(Event $event): void
    {
        // Only create campaigns if email_campaign_enabled is true
        if (!$event->email_campaign_enabled) {
            return;
        }

        $this->createEmailCampaigns($event);
    }

    /**
     * Handle the Event "updated" event.
     */
    public function updated(Event $event): void
    {
        // If email_campaign_enabled was just turned on and no campaigns exist
        if ($event->wasChanged('email_campaign_enabled') &&
            $event->email_campaign_enabled &&
            $event->emailCampaigns()->count() === 0) {
            $this->createEmailCampaigns($event);
        }
    }

    /**
     * Create email campaigns for the event
     */
    protected function createEmailCampaigns(Event $event): void
    {
        $eventDate = Carbon::parse($event->event_date);
        $now = Carbon::now();

        // Create 5-day reminder campaign (if event is more than 5 days away)
        $fiveDayBefore = $eventDate->copy()->subDays(5);
        if ($fiveDayBefore->isAfter($now)) {
            EmailCampaign::create([
                'event_id' => $event->id,
                'campaign_type' => 'reminder_5day',
                'status' => 'scheduled',
                'scheduled_at' => $fiveDayBefore->setTime(10, 0), // Send at 10 AM
                'metadata' => [
                    'event_name' => $event->name,
                    'event_date' => $event->event_date,
                    'meeting_link' => $event->meeting_link,
                ]
            ]);
        }

        // Create 1-day reminder campaign (if event is more than 1 day away)
        $oneDayBefore = $eventDate->copy()->subDay();
        if ($oneDayBefore->isAfter($now)) {
            EmailCampaign::create([
                'event_id' => $event->id,
                'campaign_type' => 'reminder_1day',
                'status' => 'scheduled',
                'scheduled_at' => $oneDayBefore->setTime(10, 0), // Send at 10 AM
                'metadata' => [
                    'event_name' => $event->name,
                    'event_date' => $event->event_date,
                    'meeting_link' => $event->meeting_link,
                ]
            ]);
        }

        // Create post-event attendance-based campaign
        // This will be sent after attendance is recorded
        EmailCampaign::create([
            'event_id' => $event->id,
            'campaign_type' => 'attendance_based',
            'status' => 'scheduled',
            'scheduled_at' => $eventDate->copy()->setTime(20, 0), // Schedule for 8 PM on event day
            'metadata' => [
                'event_name' => $event->name,
                'event_date' => $event->event_date,
                'requires_attendance' => true,
            ]
        ]);

        // Create follow-up campaign (1 day after event)
        EmailCampaign::create([
            'event_id' => $event->id,
            'campaign_type' => 'follow_up',
            'status' => 'scheduled',
            'scheduled_at' => $eventDate->copy()->addDay()->setTime(10, 0), // Send at 10 AM next day
            'metadata' => [
                'event_name' => $event->name,
                'event_date' => $event->event_date,
            ]
        ]);
    }
}