<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FollowUpEmail extends Mailable
{
    use Queueable, SerializesModels;

    protected bool $includeUnsubscribe = false;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Client $client,
        public Event $event,
        public ?Event $nextEvent,
        public string $trackingId
    ) {
        //
    }

    /**
     * Add unsubscribe link to the email.
     */
    public function withUnsubscribeLink(): self
    {
        $this->includeUnsubscribe = true;
        return $this;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Follow-up from {$this->event->name}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.follow-up',
            with: [
                'clientName' => $this->client->name,
                'eventName' => $this->event->name,
                'eventDate' => $this->event->event_date->format('F j, Y'),
                'nextEvent' => $this->nextEvent,
                'trackingId' => $this->trackingId,
                'includeUnsubscribe' => $this->includeUnsubscribe,
                'unsubscribeUrl' => $this->includeUnsubscribe
                    ? url("/unsubscribe/{$this->client->id}/" . encrypt($this->client->email))
                    : null,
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
