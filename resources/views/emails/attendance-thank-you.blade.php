<x-mail::message>
# Thank You for Attending!

Hello {{ $clientName }},

Thank you for joining us at **{{ $eventName }}** on {{ $eventDate }}! We hope you found the session valuable and engaging.

## Your Participation Matters

Your presence and participation contributed to making this event a success. We appreciate the time you took to join us and engage with the content and community.

### Key Takeaways

We covered several important topics during the session:
- Main discussion points and insights shared
- Q&A highlights and community questions
- Action items and next steps discussed

### Resources & Recording

The session materials and any shared resources will be available in your account. If a recording was made, you'll receive a separate email once it's ready for viewing.

## What's Next?

We host these events regularly to bring our community together and share valuable insights. Stay tuned for announcements about our next session!

<x-mail::panel>
**Your Feedback is Important**

We'd love to hear about your experience. What topics would you like us to cover in future sessions? Reply to this email with your suggestions.
</x-mail::panel>

Thank you again for being part of our community. We look forward to seeing you at our next event!

Warm regards,<br>
{{ config('app.name') }}

<x-mail::subcopy>
You're receiving this email because you attended {{ $eventName }} on {{ $eventDate }}. We respect your privacy and only send event-related communications.
</x-mail::subcopy>
</x-mail::message>
