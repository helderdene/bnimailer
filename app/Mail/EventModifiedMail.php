<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventModifiedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Event $event;
    public Client $client;
    public array $data;

    /**
     * Create a new message instance.
     */
    public function __construct(Event $event, Client $client, array $data)
    {
        $this->event = $event;
        $this->client = $client;
        $this->data = $data;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = 'Important: Your upcoming event has been modified';

        // Customize subject based on change type
        if (isset($this->data['template'])) {
            switch ($this->data['template']) {
                case 'event_date_changed':
                    $subject = 'Date Change: ' . $this->event->name;
                    break;
                case 'event_time_changed':
                    $subject = 'Time Change: ' . $this->event->name;
                    break;
                case 'event_details_changed':
                    $subject = 'Event Details Updated: ' . $this->event->name;
                    break;
            }
        }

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
            view: 'emails.event-modified',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}