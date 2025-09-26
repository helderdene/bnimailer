<x-mail::message>
# Follow-up: {{ $eventName }}

Hello {{ $clientName }},

Thank you for being part of our **{{ $eventName }}** community event on {{ $eventDate }}!

## Event Recap

We had an engaging session with great participation from our community. The discussions were insightful, and we hope everyone gained valuable knowledge and connections.

### Resources from the Session

As promised, here are the resources and materials from our meeting:

- **Presentation Materials:** Available in your account dashboard
- **Recording:** Will be available within 48 hours (if applicable)
- **Discussion Notes:** Key points and Q&A summary included below

<x-mail::panel>
**Key Discussion Points:**
- Main topics covered and insights shared
- Community questions and expert answers
- Action items and recommended next steps
</x-mail::panel>

@if($nextEvent)
## Save the Date: Next Event

We're excited to announce our next community gathering:

<x-mail::table>
| Event Details | |
|:------------- |:---------- |
| **Event Name** | {{ $nextEvent->name }} |
| **Date** | {{ $nextEvent->event_date->format('l, F j, Y') }} |
| **Time** | {{ $nextEvent->event_time }} |
| **Format** | Online Meeting |
</x-mail::table>

Mark your calendar now! Registration details will follow soon.

<x-mail::button :url="$nextEvent->meeting_link ?? '#'">
Learn More About Next Event
</x-mail::button>
@else
## Coming Soon

We're planning our next event and will announce details soon. Stay tuned for updates!
@endif

### Your Input Shapes Our Events

We value your feedback and suggestions. What topics would you like us to explore in future sessions? What format works best for you? Reply to this email with your thoughts.

## Stay Connected

Between events, stay connected with our community:
- Join our discussion forums
- Follow us for updates and insights
- Share your experiences and learn from others

Thank you for being an active member of our community. Your participation makes these events meaningful and valuable for everyone.

Looking forward to seeing you again soon!

Warm regards,<br>
{{ config('app.name') }}

@if($includeUnsubscribe)
<x-mail::subcopy>
If you no longer wish to receive follow-up emails from our events, you can <a href="{{ $unsubscribeUrl }}">update your email preferences</a> or <a href="{{ $unsubscribeUrl }}">unsubscribe here</a>.

Tracking ID: {{ $trackingId }}
</x-mail::subcopy>
@else
<x-mail::subcopy>
You're receiving this because you're registered for our events. Manage your email preferences in your account settings.

Tracking ID: {{ $trackingId }}
</x-mail::subcopy>
@endif
</x-mail::message>
