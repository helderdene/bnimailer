<x-mail::message>
# Event Reminder: {{ $eventName }}

Hello {{ $clientName }},

@if($reminderType === '5-day')
This is a friendly reminder that you're registered for our upcoming event in **5 days**!
@else
**Tomorrow is the day!** We're looking forward to seeing you at our event.
@endif

## Event Details

**Event:** {{ $eventName }}
**Date:** {{ $eventDate }}
**Time:** {{ $eventTime }}
**Format:** Online Meeting

<x-mail::button :url="$meetingLink">
Join Meeting
</x-mail::button>

@if($reminderType === '5-day')
### What to Expect

- Interactive discussion and Q&A session
- Valuable insights and practical takeaways
- Networking opportunities with other participants

We recommend saving the meeting link and adding this event to your calendar to ensure you don't miss it.
@else
### Before You Join

- Test your audio and video connection
- Find a quiet space with good internet
- Have any questions ready for the Q&A session
- Join a few minutes early to ensure everything works

The meeting link will be active 10 minutes before the scheduled start time.
@endif

If you can no longer attend, please let us know so we can offer your spot to someone on the waiting list.

Looking forward to seeing you {{ $daysUntil === 1 ? 'tomorrow' : 'soon' }}!

Best regards,<br>
{{ config('app.name') }}

<x-mail::subcopy>
If you're having trouble clicking the "Join Meeting" button, copy and paste the URL below into your web browser:
{{ $meetingLink }}
</x-mail::subcopy>
</x-mail::message>
