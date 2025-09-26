<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\AttendanceAnalyticsService;
use App\Jobs\ExportAttendanceData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AttendanceApiController extends Controller
{
    protected AttendanceAnalyticsService $analyticsService;

    public function __construct(AttendanceAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Get attendance history with pagination
     */
    public function history(Request $request)
    {
        // Authorization is handled by auth middleware in routes

        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'search' => 'nullable|string|max:255',
            'per_page' => 'nullable|integer|min:1|max:100',
            'sort_by' => 'nullable|in:event_date,event_name,attendance_rate',
            'sort_direction' => 'nullable|in:asc,desc',
        ]);

        $query = DB::table('attendance_statistics')
            ->where('status', 'completed');

        if ($request->filled('start_date')) {
            $query->where('event_date', '>=', $validated['start_date']);
        }

        if ($request->filled('end_date')) {
            $query->where('event_date', '<=', $validated['end_date']);
        }

        if ($request->filled('search')) {
            $query->where('event_name', 'like', '%' . $validated['search'] . '%');
        }

        $sortBy = $validated['sort_by'] ?? 'event_date';
        $sortDirection = $validated['sort_direction'] ?? 'desc';
        $query->orderBy($sortBy, $sortDirection);

        $perPage = $validated['per_page'] ?? 20;
        $results = $query->paginate($perPage);

        return response()->json([
            'data' => $results->items(),
            'meta' => [
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'from' => $results->firstItem(),
                'to' => $results->lastItem(),
            ],
            'links' => [
                'first' => $results->url(1),
                'last' => $results->url($results->lastPage()),
                'prev' => $results->previousPageUrl(),
                'next' => $results->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Get attendance analytics
     */
    public function analytics(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $startDate = $validated['start_date'] ?? now()->subMonths(6)->format('Y-m-d');
        $endDate = $validated['end_date'] ?? now()->format('Y-m-d');

        $cacheKey = "api_analytics_{$startDate}_{$endDate}";

        $data = Cache::remember($cacheKey, 3600, function () use ($startDate, $endDate) {
            return [
                'overall_metrics' => $this->analyticsService->getOverallMetrics($startDate, $endDate),
                'monthly_trends' => $this->analyticsService->getMonthlyTrends($startDate, $endDate)
                    ->map(function ($trend) {
                        return [
                            'month' => $trend->month_label,
                            'total_events' => $trend->total_events,
                            'average_attendance_rate' => $trend->avg_attendance_rate,
                        ];
                    })->toArray(),
                'top_events' => $this->analyticsService->getTopEvents($startDate, $endDate, 10)
                    ->map(function ($event) {
                        return [
                            'event_name' => $event->event_name,
                            'event_date' => $event->event_date,
                            'attendance_rate' => $event->attendance_rate,
                        ];
                    })->toArray(),
                'lowest_events' => $this->analyticsService->getLowestAttendanceEvents($startDate, $endDate, 10)
                    ->map(function ($event) {
                        return [
                            'event_name' => $event->event_name,
                            'event_date' => $event->event_date,
                            'attendance_rate' => $event->attendance_rate,
                        ];
                    })->toArray(),
            ];
        });

        return response()->json($data);
    }

    /**
     * Get participants for a specific event
     */
    public function participants(Request $request, $eventId)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:attended,did_not_attend,all',
            'sort_by' => 'nullable|in:name,email,attendance_status,registration_date',
            'sort_direction' => 'nullable|in:asc,desc',
        ]);

        $event = Event::with('clients')->findOrFail($eventId);

        $query = $event->clients();

        if ($request->filled('status') && $validated['status'] !== 'all') {
            $query->where('attendance_status', $validated['status']);
        }

        $sortBy = $validated['sort_by'] ?? 'name';
        $sortDirection = $validated['sort_direction'] ?? 'asc';
        $query->orderBy($sortBy, $sortDirection);

        $participants = $query->get(['id', 'name', 'email', 'attendance_status', 'registration_date']);

        // Calculate statistics
        $totalParticipants = $event->clients()->count();
        $attendedCount = $event->clients()->where('attendance_status', 'attended')->count();
        $didNotAttendCount = $event->clients()->where('attendance_status', 'did_not_attend')->count();
        $attendanceRate = $totalParticipants > 0
            ? round(($attendedCount / $totalParticipants) * 100, 1)
            : 0;

        return response()->json([
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'event_date' => $event->event_date,
                'status' => $event->status,
            ],
            'participants' => $participants,
            'statistics' => [
                'total' => $totalParticipants,
                'attended' => $attendedCount,
                'did_not_attend' => $didNotAttendCount,
                'attendance_rate' => $attendanceRate,
            ],
        ]);
    }

    /**
     * Queue an export job
     */
    public function export(Request $request)
    {
        $validated = $request->validate([
            'format' => 'required|in:csv,pdf',
            'type' => 'required|in:history,analytics,participants',
            'start_date' => 'required_if:type,history,analytics|date',
            'end_date' => 'required_if:type,history,analytics|date|after_or_equal:start_date',
            'event_id' => 'required_if:type,participants|exists:events,id',
            'include_participants' => 'nullable|boolean',
        ]);

        $jobId = 'export_' . Str::uuid();

        // Store initial job status
        Cache::put($jobId, [
            'status' => 'pending',
            'created_at' => now()->toDateTimeString(),
        ], 3600);

        // Dispatch the export job
        ExportAttendanceData::dispatch(
            auth()->user(),
            $validated['format'],
            $validated['type'],
            $validated['start_date'] ?? '',
            $validated['end_date'] ?? '',
            $validated['event_id'] ?? null,
            $validated['include_participants'] ?? false,
            $jobId
        );

        // Update status to processing
        Cache::put($jobId, [
            'status' => 'processing',
            'created_at' => now()->toDateTimeString(),
        ], 3600);

        return response()->json([
            'job_id' => $jobId,
            'message' => 'Export job has been queued for processing',
            'status_url' => route('api.attendance.export.status', ['jobId' => $jobId]),
        ], 202);
    }

    /**
     * Get export job status
     */
    public function exportStatus($jobId)
    {
        $status = Cache::get($jobId);

        if (!$status) {
            return response()->json([
                'error' => 'Job not found or expired',
            ], 404);
        }

        return response()->json($status);
    }

    /**
     * Get participant history across multiple events
     */
    public function participantHistory(Request $request, $clientId)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = DB::table('clients')
            ->join('events', 'clients.event_id', '=', 'events.id')
            ->where('clients.id', $clientId)
            ->select(
                'events.id as event_id',
                'events.name as event_name',
                'events.event_date',
                'clients.attendance_status',
                'clients.registration_date'
            );

        if ($request->filled('start_date')) {
            $query->where('events.event_date', '>=', $validated['start_date']);
        }

        if ($request->filled('end_date')) {
            $query->where('events.event_date', '<=', $validated['end_date']);
        }

        $query->orderBy('events.event_date', 'desc');

        $perPage = $validated['per_page'] ?? 20;
        $results = $query->paginate($perPage);

        return response()->json([
            'data' => $results->items(),
            'meta' => [
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
            ],
        ]);
    }
}