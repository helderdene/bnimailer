<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class AttendanceReportService
{
    /**
     * Get complete report data for an event
     */
    public function getReportData(Event $event): array
    {
        return [
            'summary' => $this->getEventSummary($event),
            'statistics' => $this->getEventStatistics($event),
            'participants' => $this->getParticipantsData($event),
            'generated_at' => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Get event summary information
     */
    public function getEventSummary(Event $event): array
    {
        return [
            'event_name' => $event->name,
            'event_date' => $event->event_date->format('Y-m-d'),
            'event_time' => $event->event_date->format('H:i'),
            'description' => $event->description ?? 'N/A',
            'meeting_link' => $event->meeting_link ?? 'N/A',
        ];
    }

    /**
     * Get event attendance statistics
     */
    public function getEventStatistics(Event $event): array
    {
        $event->loadMissing('clients');

        $totalRegistered = $event->clients->count();
        $totalAttended = $event->clients->filter(function ($client) {
            return $client->attendance_status === 'attended';
        })->count();

        $totalNotAttended = $event->clients->filter(function ($client) {
            return $client->attendance_status === 'did_not_attend';
        })->count();

        $pendingAttendance = $event->clients->filter(function ($client) {
            return $client->attendance_status === 'pending';
        })->count();

        $attendanceRate = $totalRegistered > 0
            ? round(($totalAttended / $totalRegistered) * 100, 2)
            : 0;

        return [
            'total_registered' => $totalRegistered,
            'total_attended' => $totalAttended,
            'total_not_attended' => $totalNotAttended,
            'pending_attendance' => $pendingAttendance,
            'attendance_rate' => $attendanceRate,
        ];
    }

    /**
     * Get participants data with attendance status
     */
    public function getParticipantsData(Event $event): Collection
    {
        $event->loadMissing(['clients', 'emailLogs']);

        return $event->clients->map(function ($client) use ($event) {
            // Get the latest email status for this client
            $latestEmailLog = $event->emailLogs
                ->where('client_id', $client->id)
                ->sortByDesc('created_at')
                ->first();

            return [
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone ?? 'N/A',
                'registration_date' => $client->registration_date
                    ? Carbon::parse($client->registration_date)->format('Y-m-d H:i')
                    : 'N/A',
                'attendance_status' => ucfirst(str_replace('_', ' ', $client->attendance_status)),
                'email_status' => $latestEmailLog
                    ? ucfirst($latestEmailLog->status)
                    : 'No emails sent',
            ];
        });
    }

    /**
     * Format attendance status for display
     */
    public function formatAttendanceStatus($status): string
    {
        switch ($status) {
            case 'attended':
                return 'Attended';
            case 'did_not_attend':
                return 'Did Not Attend';
            case 'pending':
            default:
                return 'Pending';
        }
    }

    /**
     * Get formatted data for Excel export
     */
    public function getExcelData(Event $event): array
    {
        $reportData = $this->getReportData($event);

        // Format summary data for Excel
        $summaryData = collect([
            ['Field', 'Value'],
            ['Event Name', $reportData['summary']['event_name']],
            ['Event Date', $reportData['summary']['event_date']],
            ['Event Time', $reportData['summary']['event_time']],
            ['Description', $reportData['summary']['description']],
            ['Meeting Link', $reportData['summary']['meeting_link']],
            ['', ''],
            ['Statistics', ''],
            ['Total Registered', $reportData['statistics']['total_registered']],
            ['Total Attended', $reportData['statistics']['total_attended']],
            ['Did Not Attend', $reportData['statistics']['total_not_attended']],
            ['Pending Attendance', $reportData['statistics']['pending_attendance']],
            ['Attendance Rate', $reportData['statistics']['attendance_rate'] . '%'],
            ['', ''],
            ['Report Generated', $reportData['generated_at']],
        ]);

        return [
            'summary' => $summaryData,
            'participants' => $reportData['participants'],
        ];
    }

    /**
     * Prepare data for async processing (for large events)
     */
    public function prepareAsyncExportData(Event $event): array
    {
        // For events with many participants, we might want to chunk the data
        $participantCount = $event->clients()->count();

        if ($participantCount > 100) {
            return [
                'event_id' => $event->id,
                'participant_count' => $participantCount,
                'should_queue' => true,
                'estimated_time' => $this->estimateProcessingTime($participantCount),
            ];
        }

        return [
            'event_id' => $event->id,
            'participant_count' => $participantCount,
            'should_queue' => false,
            'estimated_time' => 0,
        ];
    }

    /**
     * Estimate processing time based on participant count
     */
    protected function estimateProcessingTime(int $participantCount): int
    {
        // Rough estimate: 1 second per 50 participants
        return ceil($participantCount / 50);
    }

    /**
     * Validate event can be exported
     */
    public function canExportEvent(Event $event): array
    {
        $errors = [];

        if (!$event->exists) {
            $errors[] = 'Event does not exist';
        }

        if ($event->clients()->count() === 0) {
            // This is not an error, just a warning
            $warnings[] = 'Event has no registered participants';
        }

        return [
            'can_export' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings ?? [],
        ];
    }
}