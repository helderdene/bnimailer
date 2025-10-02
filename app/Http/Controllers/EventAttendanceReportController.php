<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Exports\AttendanceReportExport;
use App\Services\AttendanceReportService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class EventAttendanceReportController extends Controller
{
    use AuthorizesRequests;

    protected AttendanceReportService $reportService;

    public function __construct(AttendanceReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Export attendance report for an event
     */
    public function export(Event $event)
    {
        // Authorize the request
        $this->authorize('exportReport', $event);

        // Validate the event can be exported
        $validation = $this->reportService->canExportEvent($event);

        if (!$validation['can_export']) {
            return response()->json([
                'error' => 'Cannot export report',
                'errors' => $validation['errors'],
            ], 400);
        }

        try {
            // Log the export action
            Log::info('Attendance report export', [
                'event_id' => $event->id,
                'user_id' => auth()->id(),
                'participant_count' => $event->clients()->count(),
            ]);

            // Generate filename with event name and date
            $eventName = preg_replace('/[^A-Za-z0-9\-]/', '-', $event->name);
            $eventName = preg_replace('/-+/', '-', $eventName); // Replace multiple hyphens with single
            $eventName = trim($eventName, '-'); // Remove leading/trailing hyphens
            $eventDate = $event->event_date->format('Y-m-d');
            $filename = strtolower($eventName) . '-' . $eventDate . '-attendance-report.xlsx';

            // Return the Excel download
            return Excel::download(new AttendanceReportExport($event), $filename);
        } catch (\Exception $e) {
            Log::error('Failed to generate attendance report', [
                'event_id' => $event->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Failed to generate report. Please try again later.',
            ], 500);
        }
    }

    /**
     * Check async report generation status (for future implementation)
     */
    public function checkStatus(Event $event, Request $request)
    {
        // Authorize the request
        $this->authorize('exportReport', $event);

        $jobId = $request->get('job_id');

        // This is a placeholder for future async implementation
        return response()->json([
            'status' => 'completed',
            'download_url' => route('events.attendance-report.export', $event),
        ]);
    }
}