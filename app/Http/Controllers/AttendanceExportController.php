<?php

namespace App\Http\Controllers;

use App\Jobs\ExportAttendanceData;
use App\Services\AttendanceExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendanceExportController extends Controller
{
    protected AttendanceExportService $exportService;

    public function __construct(AttendanceExportService $exportService)
    {
        $this->exportService = $exportService;
    }

    /**
     * Queue an export job
     */
    public function export(Request $request)
    {
        $validated = $request->validate([
            'format' => 'required|in:csv,pdf',
            'type' => 'in:history,analytics,participants',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'event_id' => 'nullable|exists:events,id',
            'include_participants' => 'boolean',
        ]);

        $jobId = Str::uuid()->toString();

        // Queue the export job
        ExportAttendanceData::dispatch(
            auth()->user(),
            $validated['format'],
            $validated['type'] ?? 'history',
            $validated['start_date'] ?? now()->subMonths(6)->format('Y-m-d'),
            $validated['end_date'] ?? now()->format('Y-m-d'),
            $validated['event_id'] ?? null,
            $validated['include_participants'] ?? false,
            $jobId
        );

        return response()->json([
            'status' => 'processing',
            'job_id' => $jobId,
            'message' => 'Export has been queued for processing',
        ]);
    }

    /**
     * Export attendance history as CSV (synchronous for small datasets)
     */
    public function exportCsv(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'include_participants' => 'boolean',
            'stream' => 'boolean',
            'sync' => 'boolean',
        ]);

        $startDate = $validated['start_date'] ?? now()->subMonths(6)->format('Y-m-d');
        $endDate = $validated['end_date'] ?? now()->format('Y-m-d');
        $includeParticipants = $validated['include_participants'] ?? false;
        $stream = $validated['stream'] ?? false;

        if ($stream || $request->get('sync')) {
            // Stream response for large datasets
            return $this->exportService->streamCsvExport(
                $startDate,
                $endDate,
                $includeParticipants
            );
        }

        // Queue for background processing
        return $this->export($request);
    }

    /**
     * Export attendance history as PDF (synchronous for small datasets)
     */
    public function exportPdf(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'sync' => 'boolean',
        ]);

        $startDate = $validated['start_date'] ?? now()->subMonths(6)->format('Y-m-d');
        $endDate = $validated['end_date'] ?? now()->format('Y-m-d');

        if ($request->get('sync')) {
            // Generate PDF synchronously
            return $this->exportService->generatePdfExport(
                $startDate,
                $endDate
            );
        }

        // Queue for background processing
        return $this->export($request);
    }

    /**
     * Export participants for a specific event
     */
    public function exportParticipants($eventId, Request $request)
    {
        $validated = $request->validate([
            'format' => 'required|in:csv,pdf',
            'attendance_filter' => 'nullable|in:all,attended,did_not_attend,pending',
            'sync' => 'boolean',
        ]);

        if ($request->get('sync')) {
            if ($validated['format'] === 'csv') {
                return $this->exportService->exportParticipantsCsv(
                    $eventId,
                    $validated['attendance_filter'] ?? 'all'
                );
            } else {
                return $this->exportService->exportParticipantsPdf(
                    $eventId,
                    $validated['attendance_filter'] ?? 'all'
                );
            }
        }

        // Queue for background processing
        $request->merge(['event_id' => $eventId, 'type' => 'participants']);
        return $this->export($request);
    }

    /**
     * Export analytics data
     */
    public function exportAnalytics(Request $request)
    {
        $validated = $request->validate([
            'format' => 'required|in:csv,pdf',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $request->merge(['type' => 'analytics']);
        return $this->export($request);
    }

    /**
     * Download completed export file
     */
    public function download(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|string',
        ]);

        $filePath = $validated['file'];

        // Security check - ensure file is in exports directory
        if (!str_starts_with($filePath, 'exports/')) {
            abort(403, 'Invalid file path');
        }

        if (!Storage::disk('local')->exists($filePath)) {
            abort(404, 'File not found');
        }

        $mimeType = str_ends_with($filePath, '.pdf') ? 'application/pdf' : 'text/csv; charset=UTF-8';
        $filename = basename($filePath);

        return Storage::disk('local')->download($filePath, $filename, [
            'Content-Type' => $mimeType,
        ]);
    }

    /**
     * Check export job status
     */
    public function status($jobId)
    {
        // Check if file exists
        $csvFile = "exports/export_{$jobId}.csv";
        $pdfFile = "exports/export_{$jobId}.pdf";

        if (Storage::disk('local')->exists($csvFile)) {
            return response()->json([
                'status' => 'completed',
                'file' => $csvFile,
                'download_url' => route('attendance.export.download', ['file' => $csvFile]),
            ]);
        }

        if (Storage::disk('local')->exists($pdfFile)) {
            return response()->json([
                'status' => 'completed',
                'file' => $pdfFile,
                'download_url' => route('attendance.export.download', ['file' => $pdfFile]),
            ]);
        }

        // Still processing
        return response()->json([
            'status' => 'processing',
            'message' => 'Export is still being processed',
        ]);
    }
}