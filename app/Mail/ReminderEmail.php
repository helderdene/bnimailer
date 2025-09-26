<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReminderEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Client $client,
        public Event $event,
        public string $reminderType
    ) {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->reminderType === '5-day'
            ? "Reminder: {$this->event->name} in 5 Days"
            : "Tomorrow: {$this->event->name}";

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.reminder',
            with: [
                'clientName' => $this->client->name,
                'eventName' => $this->event->name,
                'eventDate' => $this->event->event_date->format('l, F j, Y'),
                'eventTime' => $this->event->event_time,
                'meetingLink' => $this->event->meeting_link,
                'reminderType' => $this->reminderType,
                'daysUntil' => $this->reminderType === '5-day' ? 5 : 1,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
