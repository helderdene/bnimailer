<?php

namespace App\Observers;

use App\Models\Client;
use App\Models\EmailLog;

class ClientObserver
{
    /**
     * Handle the Client "created" event.
     */
    public function created(Client $client): void
    {
        // When a client registers, create email logs for all campaigns
        $event = $client->event;

        if (!$event || !$event->email_campaign_enabled) {
            return;
        }

        // Get all campaigns for this event
        $campaigns = $event->emailCampaigns;

        foreach ($campaigns as $campaign) {
            // Create email log for this client and campaign
            EmailLog::create([
                'campaign_id' => $campaign->id,
                'client_id' => $client->id,
                'event_id' => $event->id,
                'email_type' => $campaign->campaign_type,
                'recipient_email' => $client->email,
                'subject' => $this->generateSubject($campaign->campaign_type, $event->name),
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Generate email subject based on campaign type
     */
    private function generateSubject(string $campaignType, string $eventName): string
    {
        return match ($campaignType) {
            'reminder_5day' => "Reminder: {$eventName} in 5 Days",
            'reminder_1day' => "Tomorrow: {$eventName}",
            'attendance_based' => "Thank you for attending {$eventName}",
            'follow_up' => "Follow-up from {$eventName}",
            default => "Update from {$eventName}",
        };
    }
}