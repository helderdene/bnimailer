<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Client;
use App\Models\EmailLog;
use App\Services\EmailCampaignService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EventAttendanceController extends Controller
{
    public function __construct(
        protected EmailCampaignService $campaignService
    ) {}

    /**
     * Record attendance for an event.
     */
    public function recordAttendance(Request $request, Event $event): JsonResponse
    {
        // Check if attendance has already been recorded
        if ($event->attendance_updated) {
            return response()->json([
                'message' => 'Attendance already recorded',
            ], 409);
        }

        // Validate the request
        $validator = Validator::make($request->all(), [
            'attendees' => 'present|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Validate that all attendee IDs belong to this event
        $attendeeIds = $request->input('attendees', []);
        $invalidIds = [];

        foreach ($attendeeIds as $clientId) {
            $client = Client::find($clientId);
            if (!$client || $client->event_id !== $event->id) {
                $invalidIds[] = $clientId;
            }
        }

        if (!empty($invalidIds)) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => [
                    'attendees' => ['Some attendees do not belong to this event.']
                ],
            ], 422);
        }

        // Process attendance in a transaction
        $result = DB::transaction(function () use ($event, $attendeeIds) {
            // Get all clients for this event
            $allClients = $event->clients;

            $attendedCount = 0;
            $absentCount = 0;
            $emailsQueued = [
                'thank_you' => 0,
                'missed_event' => 0,
            ];

            foreach ($allClients as $client) {
                if (in_array($client->id, $attendeeIds)) {
                    // Client attended
                    $client->markAsAttended();
                    $attendedCount++;

                    // Cancel any "missed" emails and ensure "thank you" emails are ready
                    $this->updateAttendanceEmails($client, 'attended');
                    $emailsQueued['thank_you']++;
                } else {
                    // Client did not attend
                    $client->markAsDidNotAttend();
                    $absentCount++;

                    // Cancel any "thank you" emails and ensure "missed" emails are ready
                    $this->updateAttendanceEmails($client, 'did_not_attend');
                    $emailsQueued['missed_event']++;
                }
            }

            // Mark attendance as recorded
            $event->update([
                'attendance_updated' => true,
                'attendance_recorded_at' => now(),
            ]);

            // Trigger processing of attendance-based email campaign
            $this->processAttendanceEmailCampaign($event);

            return [
                'attended_count' => $attendedCount,
                'absent_count' => $absentCount,
                'emails_queued' => $emailsQueued,
            ];
        });

        return response()->json([
            'message' => 'Attendance recorded successfully',
            'attended_count' => $result['attended_count'],
            'absent_count' => $result['absent_count'],
            'emails_queued' => $result['emails_queued'],
        ]);
    }

    /**
     * Update attendance-based emails for a client.
     */
    protected function updateAttendanceEmails(Client $client, string $attendanceStatus): void
    {
        // Get all attendance-based email logs for this client
        $emailLogs = EmailLog::where('client_id', $client->id)
            ->where('event_id', $client->event_id)
            ->whereIn('email_type', ['attendance_thank_you', 'attendance_missed'])
            ->where('status', 'pending')
            ->get();

        foreach ($emailLogs as $log) {
            if ($attendanceStatus === 'attended') {
                // Cancel "missed" emails
                if ($log->email_type === 'attendance_missed') {
                    $log->update([
                        'status' => 'cancelled',
                        'error_message' => 'Client attended the event',
                    ]);
                }
            } else {
                // Cancel "thank you" emails
                if ($log->email_type === 'attendance_thank_you') {
                    $log->update([
                        'status' => 'cancelled',
                        'error_message' => 'Client did not attend the event',
                    ]);
                }
            }
        }
    }

    /**
     * Process attendance-based email campaign after recording attendance.
     */
    protected function processAttendanceEmailCampaign(Event $event): void
    {
        // Find the attendance-based campaign for this event
        $campaign = $event->emailCampaigns()
            ->where('campaign_type', 'attendance_based')
            ->where('status', 'scheduled')
            ->first();

        if ($campaign) {
            // Process the campaign immediately since attendance is now recorded
            $this->campaignService->processCampaign($campaign);
        }
    }
}