<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Modified</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
        <h1 style="color: #0066cc; margin: 0;">Event Update Notice</h1>
    </div>

    <p>Dear {{ $client->name }},</p>

    <p>We wanted to inform you that there have been important changes to the following event:</p>

    <div style="background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin: 20px 0;">
        <h2 style="color: #495057; margin-top: 0;">{{ $event->name }}</h2>

        @if(isset($data['template']) && $data['template'] === 'event_date_changed')
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px; margin: 15px 0;">
                <strong style="color: #856404;">Date Changed:</strong><br>
                @if(isset($data['original']['event_date']))
                    <span style="text-decoration: line-through; color: #6c757d;">
                        Previous: {{ \Carbon\Carbon::parse($data['original']['event_date'])->format('l, F j, Y') }}
                    </span><br>
                @endif
                <strong>New Date: {{ $event->event_date->format('l, F j, Y') }}</strong>
            </div>
        @endif

        @if(isset($data['template']) && $data['template'] === 'event_time_changed')
            <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 10px; margin: 15px 0;">
                <strong style="color: #856404;">Time Changed:</strong><br>
                @if(isset($data['original']['event_time']))
                    <span style="text-decoration: line-through; color: #6c757d;">
                        Previous: {{ \Carbon\Carbon::parse($data['original']['event_time'])->format('g:i A') }}
                    </span><br>
                @endif
                <strong>New Time: {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }} {{ $event->timezone }}</strong>
            </div>
        @endif

        <div style="margin-top: 15px;">
            <h3 style="color: #495057; margin-bottom: 10px;">Updated Event Details:</h3>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 8px;">
                    <strong>📅 Date:</strong> {{ $event->event_date->format('l, F j, Y') }}
                </li>
                <li style="margin-bottom: 8px;">
                    <strong>🕐 Time:</strong> {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }} {{ $event->timezone }}
                </li>
                @if($event->meeting_link)
                    <li style="margin-bottom: 8px;">
                        <strong>🔗 Meeting Link:</strong>
                        <a href="{{ $event->meeting_link }}" style="color: #0066cc;">Join Meeting</a>
                    </li>
                @endif
                @if($event->description)
                    <li style="margin-bottom: 8px;">
                        <strong>📝 Description:</strong> {{ $event->description }}
                    </li>
                @endif
            </ul>
        </div>

        @if(isset($data['template']) && $data['template'] === 'event_details_changed')
            @if(isset($data['changes']['meeting_link']))
                <div style="background: #d1ecf1; border-left: 4px solid #17a2b8; padding: 10px; margin: 15px 0;">
                    <strong style="color: #0c5460;">Meeting Link Updated</strong><br>
                    Please use the new meeting link above to join the event.
                </div>
            @endif
        @endif
    </div>

    <div style="background: #e7f3ff; padding: 15px; border-radius: 8px; margin: 20px 0;">
        <p style="margin: 0;"><strong>Important:</strong> Please update your calendar with these new details. If you have any questions or concerns, please don't hesitate to contact us.</p>
    </div>

    @if(isset($data['affected_events']) && $data['affected_events'] > 1)
        <p style="color: #6c757d; font-size: 14px;">
            <em>Note: This change affects {{ $data['affected_events'] }} recurring events in this series.</em>
        </p>
    @endif

    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6;">
        <p style="color: #6c757d; font-size: 12px; margin: 0;">
            You're receiving this email because you're registered for this event.
        </p>
    </div>
</body>
</html>