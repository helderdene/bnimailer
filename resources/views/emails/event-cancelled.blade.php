<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Cancelled</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: #dc3545; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <h1 style="color: #ffffff; margin: 0;">Event Cancellation Notice</h1>
    </div>

    <p>Dear {{ $client->name }},</p>

    <p>We regret to inform you that the following event has been cancelled:</p>

    <div style="background: #ffffff; border: 2px solid #dc3545; border-radius: 8px; padding: 20px; margin: 20px 0;">
        <h2 style="color: #495057; margin-top: 0;">{{ $event->name }}</h2>

        <div style="background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 15px 0;">
            <strong style="color: #721c24; font-size: 18px;">❌ This Event Has Been Cancelled</strong>
        </div>

        <div style="margin-top: 15px;">
            <h3 style="color: #495057; margin-bottom: 10px;">Original Event Details:</h3>
            <ul style="list-style: none; padding: 0; color: #6c757d;">
                <li style="margin-bottom: 8px;">
                    <strong>📅 Date:</strong> {{ $event->event_date->format('l, F j, Y') }}
                </li>
                <li style="margin-bottom: 8px;">
                    <strong>🕐 Time:</strong> {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }} {{ $event->timezone }}
                </li>
            </ul>
        </div>

        @if($reason)
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px; margin: 15px 0;">
                <strong style="color: #856404;">Reason for Cancellation:</strong><br>
                {{ $reason }}
            </div>
        @endif
    </div>

    <div style="background: #e7f3ff; padding: 15px; border-radius: 8px; margin: 20px 0;">
        <p style="margin: 0;"><strong>What's Next?</strong></p>
        <ul style="margin: 10px 0 0 0; padding-left: 20px;">
            <li>Please remove this event from your calendar</li>
            <li>We will notify you if the event is rescheduled</li>
            <li>Contact us if you have any questions</li>
        </ul>
    </div>

    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0;">
        <p style="margin: 0;">We apologize for any inconvenience this may cause. Thank you for your understanding.</p>
    </div>

    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6;">
        <p style="color: #6c757d; font-size: 12px; margin: 0;">
            You're receiving this email because you were registered for this event.
        </p>
    </div>
</body>
</html>