<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AttendanceMissedEmail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Client $client,
        public Event $event
    ) {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "We missed you at {$this->event->name}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $nextEvent = Event::active()
            ->upcoming()
            ->where('event_date', '>', now())
            ->first();

        return new Content(
            markdown: 'emails.attendance-missed',
            with: [
                'clientName' => $this->client->name,
                'eventName' => $this->event->name,
                'eventDate' => $this->event->event_date->format('F j, Y'),
                'nextEvent' => $nextEvent,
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
