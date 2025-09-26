<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Client;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceExportService
{
    /**
     * Stream CSV export for large datasets
     */
    public function streamCsvExport(string $startDate, string $endDate, bool $includeParticipants = false): StreamedResponse
    {
        $filename = 'attendance_history_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($startDate, $endDate, $includeParticipants) {
            $handle = fopen('php://output', 'w');

            // Add UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Write headers
            fputcsv($handle, [
                'Event Name',
                'Event Date',
                'Total Participants',
                'Attended',
                'Did Not Attend',
                'Attendance Rate'
            ]);

            // Stream data in chunks
            DB::table('attendance_statistics')
                ->where('status', 'completed')
                ->whereBetween('event_date', [$startDate, $endDate])
                ->orderBy('event_date', 'desc')
                ->chunk(100, function ($events) use ($handle, $includeParticipants) {
                    foreach ($events as $event) {
                        fputcsv($handle, [
                            $event->event_name,
                            $event->event_date,
                            $event->total_participants,
                            $event->attended_count,
                            $event->did_not_attend_count,
                            $event->attendance_rate . '%'
                        ]);

                        if ($includeParticipants) {
                            $this->addParticipantDetails($handle, $event->event_id);
                        }
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export attendance history to CSV file
     */
    public function exportHistoryToCsv(string $startDate, string $endDate, bool $includeParticipants = false, string $jobId = ''): string
    {
        $filename = 'exports/attendance_history_' . now()->format('Y-m-d') . '_' . ($jobId ?: uniqid()) . '.csv';
        $content = '';

        // Add UTF-8 BOM
        $content .= chr(0xEF) . chr(0xBB) . chr(0xBF);

        // Headers
        $headers = ['Event Name', 'Event Date', 'Total Participants', 'Attended', 'Did Not Attend', 'Attendance Rate'];
        $content .= implode(',', $headers) . "\n";

        // Get data
        $events = DB::table('attendance_statistics')
            ->where('status', 'completed')
            ->whereBetween('event_date', [$startDate, $endDate])
            ->orderBy('event_date', 'desc')
            ->get();

        foreach ($events as $event) {
            $row = [
                $event->event_name,
                $event->event_date,
                $event->total_participants,
                $event->attended_count,
                $event->did_not_attend_count,
                $event->attendance_rate . '%'
            ];
            $content .= '"' . implode('","', $row) . '"' . "\n";
        }

        Storage::disk('local')->put($filename, $content);

        return $filename;
    }

    /**
     * Generate PDF export
     */
    public function generatePdfExport(string $startDate, string $endDate): \Illuminate\Http\Response
    {
        $events = DB::table('attendance_statistics')
            ->where('status', 'completed')
            ->whereBetween('event_date', [$startDate, $endDate])
            ->orderBy('event_date', 'desc')
            ->get();

        $overallStats = DB::table('attendance_statistics')
            ->where('status', 'completed')
            ->whereBetween('event_date', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total_events,
                SUM(total_participants) as total_participants,
                SUM(attended_count) as total_attended,
                AVG(attendance_rate) as avg_attendance_rate
            ')
            ->first();

        $pdf = Pdf::loadView('exports.attendance-history', [
            'events' => $events,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'overallStats' => $overallStats,
        ]);

        return $pdf->download('attendance_history_' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Export attendance history to PDF file
     */
    public function exportHistoryToPdf(string $startDate, string $endDate, string $jobId = ''): string
    {
        $filename = 'exports/attendance_history_' . now()->format('Y-m-d') . '_' . ($jobId ?: uniqid()) . '.pdf';

        $events = DB::table('attendance_statistics')
            ->where('status', 'completed')
            ->whereBetween('event_date', [$startDate, $endDate])
            ->orderBy('event_date', 'desc')
            ->get();

        $overallStats = DB::table('attendance_statistics')
            ->where('status', 'completed')
            ->whereBetween('event_date', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total_events,
                SUM(total_participants) as total_participants,
                SUM(attended_count) as total_attended,
                AVG(attendance_rate) as avg_attendance_rate
            ')
            ->first();

        $pdf = Pdf::loadView('exports.attendance-history', [
            'events' => $events,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'overallStats' => $overallStats,
        ]);

        Storage::disk('local')->put($filename, $pdf->output());

        return $filename;
    }

    /**
     * Export participants for a specific event
     */
    public function exportParticipantsCsv($eventId, string $attendanceFilter = 'all', string $jobId = ''): string
    {
        $filename = 'exports/participants_event_' . $eventId . '_' . now()->format('Y-m-d') . '_' . ($jobId ?: uniqid()) . '.csv';

        $event = Event::findOrFail($eventId);
        $query = $event->clients();

        if ($attendanceFilter !== 'all') {
            $query->where('attendance_status', $attendanceFilter);
        }

        $participants = $query->orderBy('name')->get();

        $content = '';
        $content .= chr(0xEF) . chr(0xBB) . chr(0xBF); // UTF-8 BOM

        // Headers
        $headers = ['Name', 'Email', 'Registration Date', 'Attendance Status', 'Notes'];
        $content .= implode(',', $headers) . "\n";

        foreach ($participants as $participant) {
            $row = [
                $participant->name,
                $participant->email,
                $participant->registration_date,
                ucfirst(str_replace('_', ' ', $participant->attendance_status)),
                $participant->notes ?? ''
            ];
            $content .= '"' . implode('","', $row) . '"' . "\n";
        }

        Storage::disk('local')->put($filename, $content);

        return $filename;
    }

    /**
     * Export participants to PDF
     */
    public function exportParticipantsPdf($eventId, string $attendanceFilter = 'all', string $jobId = ''): string
    {
        $filename = 'exports/participants_event_' . $eventId . '_' . now()->format('Y-m-d') . '_' . ($jobId ?: uniqid()) . '.pdf';

        $event = Event::findOrFail($eventId);
        $query = $event->clients();

        if ($attendanceFilter !== 'all') {
            $query->where('attendance_status', $attendanceFilter);
        }

        $participants = $query->orderBy('name')->get();

        $pdf = Pdf::loadView('exports.participants', [
            'event' => $event,
            'participants' => $participants,
            'attendanceFilter' => $attendanceFilter,
        ]);

        Storage::disk('local')->put($filename, $pdf->output());

        return $filename;
    }

    /**
     * Export analytics data to CSV
     */
    public function exportAnalyticsToCsv(string $startDate, string $endDate, string $jobId = ''): string
    {
        $filename = 'exports/analytics_' . now()->format('Y-m-d') . '_' . ($jobId ?: uniqid()) . '.csv';

        $analyticsService = app(AttendanceAnalyticsService::class);

        $overallMetrics = $analyticsService->getOverallMetrics($startDate, $endDate);
        $monthlyTrends = $analyticsService->getMonthlyTrends($startDate, $endDate);
        $topEvents = $analyticsService->getTopEvents($startDate, $endDate);

        $content = '';
        $content .= chr(0xEF) . chr(0xBB) . chr(0xBF); // UTF-8 BOM

        // Overall Metrics Section
        $content .= "Overall Metrics\n";
        $content .= "Metric,Value\n";
        $content .= "Total Events," . $overallMetrics['total_events'] . "\n";
        $content .= "Total Participants," . $overallMetrics['total_participants'] . "\n";
        $content .= "Total Attended," . $overallMetrics['total_attended'] . "\n";
        $content .= "Average Attendance Rate," . $overallMetrics['average_attendance_rate'] . "%\n";
        $content .= "\n";

        // Monthly Trends Section
        $content .= "Monthly Trends\n";
        $content .= "Month,Total Events,Average Attendance Rate\n";
        foreach ($monthlyTrends as $trend) {
            $content .= $trend->month_label . "," . $trend->total_events . "," . $trend->avg_attendance_rate . "%\n";
        }
        $content .= "\n";

        // Top Events Section
        $content .= "Top Performing Events\n";
        $content .= "Event Name,Date,Attendance Rate\n";
        foreach ($topEvents as $event) {
            $content .= '"' . $event->event_name . '",' . $event->event_date . "," . $event->attendance_rate . "%\n";
        }

        Storage::disk('local')->put($filename, $content);

        return $filename;
    }

    /**
     * Export analytics to PDF
     */
    public function exportAnalyticsToPdf(string $startDate, string $endDate, string $jobId = ''): string
    {
        $filename = 'exports/analytics_' . now()->format('Y-m-d') . '_' . ($jobId ?: uniqid()) . '.pdf';

        $analyticsService = app(AttendanceAnalyticsService::class);

        $data = [
            'overallMetrics' => $analyticsService->getOverallMetrics($startDate, $endDate),
            'monthlyTrends' => $analyticsService->getMonthlyTrends($startDate, $endDate),
            'topEvents' => $analyticsService->getTopEvents($startDate, $endDate),
            'lowestEvents' => $analyticsService->getLowestAttendanceEvents($startDate, $endDate),
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];

        $pdf = Pdf::loadView('exports.analytics', $data);

        Storage::disk('local')->put($filename, $pdf->output());

        return $filename;
    }

    /**
     * Add participant details to CSV
     */
    protected function addParticipantDetails($handle, $eventId): void
    {
        $participants = Client::where('event_id', $eventId)
            ->orderBy('name')
            ->get();

        foreach ($participants as $participant) {
            fputcsv($handle, [
                '  - ' . $participant->name,
                $participant->email,
                '',
                '',
                '',
                ucfirst(str_replace('_', ' ', $participant->attendance_status))
            ]);
        }
    }
}