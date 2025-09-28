<?php

namespace App\Jobs;

use App\Models\Client;
use App\Models\EmailLog;
use App\Models\Event;
use App\Mail\EventModifiedMail;
use App\Mail\EventCancelledMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EventNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $event;
    public $client;
    public $type;
    public $data;
    public $template;

    /**
     * Create a new job instance.
     */
    public function __construct(Event $event, Client $client, string $type, array $data = [])
    {
        $this->event = $event;
        $this->client = $client;
        $this->type = $type;
        $this->data = $data;
        $this->template = $data['template'] ?? null;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $mail = null;

            switch ($this->type) {
                case 'modification':
                    $mail = new EventModifiedMail($this->event, $this->client, $this->data);
                    break;

                case 'cancellation':
                    $mail = new EventCancelledMail($this->event, $this->client, $this->data['reason'] ?? '');
                    break;

                case 'bulk_modification':
                    $mail = new EventModifiedMail($this->event, $this->client, $this->data);
                    break;

                default:
                    Log::warning('Unknown event notification type', [
                        'type' => $this->type,
                        'event_id' => $this->event->id,
                        'client_id' => $this->client->id,
                    ]);
                    return;
            }

            // Send the email
            Mail::to($this->client->email)->send($mail);

            // Log the email
            EmailLog::create([
                'event_id' => $this->event->id,
                'participant_id' => $this->client->id,
                'email_type' => $this->type,
                'recipient_email' => $this->client->email,
                'subject' => $mail->subject ?? 'Event Notification',
                'sent_at' => now(),
                'status' => 'sent',
            ]);

            Log::info('Event notification sent', [
                'type' => $this->type,
                'event_id' => $this->event->id,
                'client_email' => $this->client->email,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send event notification', [
                'type' => $this->type,
                'event_id' => $this->event->id,
                'client_id' => $this->client->id,
                'error' => $e->getMessage(),
            ]);

            // Log failed email attempt
            EmailLog::create([
                'event_id' => $this->event->id,
                'participant_id' => $this->client->id,
                'email_type' => $this->type,
                'recipient_email' => $this->client->email,
                'subject' => 'Event Notification',
                'sent_at' => now(),
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            // Re-throw to trigger retry
            throw $e;
        }
    }

    /**
     * The job failed to process.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Event notification job failed permanently', [
            'type' => $this->type,
            'event_id' => $this->event->id,
            'client_id' => $this->client->id,
            'error' => $exception->getMessage(),
        ]);
    }
}