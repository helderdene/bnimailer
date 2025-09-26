<x-mail::message>
# We Missed You!

Hello {{ $clientName }},

We noticed you weren't able to join us for **{{ $eventName }}** on {{ $eventDate }}. We missed having you there!

## What You Missed

The session covered valuable topics and discussions that we think you would have found interesting. While we can't recreate the live experience, we don't want you to miss out completely.

### Session Highlights

During the event, we discussed:
- Key insights and main talking points
- Community Q&A and shared experiences
- Practical takeaways and action items

### Catch Up Options

**Recording Available:** If the session was recorded, we'll send you a link to watch it at your convenience once it's ready.

**Materials:** Any presentation slides or resources shared during the session will be made available to all registered participants.

@if($nextEvent)
## Join Us Next Time

Great news! Our next event is already scheduled:

<x-mail::panel>
**{{ $nextEvent->name }}**
📅 {{ $nextEvent->event_date->format('l, F j, Y') }}
🕐 {{ $nextEvent->event_time }}
</x-mail::panel>

We'd love to see you there! Your spot from this event can be transferred to the next one if you'd like.

<x-mail::button :url="$nextEvent->meeting_link ?? '#'">
Register for Next Event
</x-mail::button>
@else
## Stay Connected

We regularly host these valuable sessions. Make sure you're subscribed to our event notifications so you don't miss the next opportunity to join us.
@endif

### We're Here to Help

If something came up that prevented you from attending, or if you're having technical difficulties accessing our events, please let us know. We want to ensure everyone can participate.

We hope to see you at our next gathering!

Best regards,<br>
{{ config('app.name') }}

<x-mail::subcopy>
You're receiving this email because you were registered for {{ $eventName }}. If you no longer wish to receive event notifications, you can update your preferences in your account settings.
</x-mail::subcopy>
</x-mail::message>
