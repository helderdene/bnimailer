<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class EmailLogController extends Controller
{
    /**
     * Display a listing of email logs.
     */
    public function index(Request $request): JsonResponse
    {
        $query = EmailLog::with('client:id,name,email');

        // Apply filters
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->has('event_id')) {
            $query->where('event_id', $request->event_id);
        }

        if ($request->has('campaign_id')) {
            $query->where('campaign_id', $request->campaign_id);
        }

        if ($request->has('email_type')) {
            $query->where('email_type', $request->email_type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from')) {
            $query->where('created_at', '>=', Carbon::parse($request->date_from));
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', Carbon::parse($request->date_to));
        }

        // Search by recipient email
        if ($request->has('search')) {
            $query->where('recipient_email', 'like', '%' . $request->search . '%');
        }

        // Order by most recent first
        $query->orderBy('created_at', 'desc');

        $perPage = $request->get('per_page', 50);
        $logs = $query->paginate($perPage);

        // Calculate statistics for meta
        $stats = $this->calculateStatistics($request);

        // Add statistics directly to response
        $response = $logs->toArray();
        $response = array_merge($response, $stats);

        return response()->json($response);
    }

    /**
     * Display the specified email log.
     */
    public function show(EmailLog $emailLog): JsonResponse
    {
        $emailLog->load([
            'client',
            'event',
            'campaign',
        ]);

        return response()->json([
            'data' => $emailLog,
        ]);
    }

    /**
     * Calculate statistics for the current filter.
     */
    protected function calculateStatistics(Request $request): array
    {
        $query = EmailLog::query();

        // Apply same filters as index
        if ($request->has('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->has('event_id')) {
            $query->where('event_id', $request->event_id);
        }

        if ($request->has('campaign_id')) {
            $query->where('campaign_id', $request->campaign_id);
        }

        if ($request->has('email_type')) {
            $query->where('email_type', $request->email_type);
        }

        if ($request->has('date_from')) {
            $query->where('created_at', '>=', Carbon::parse($request->date_from));
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', Carbon::parse($request->date_to));
        }

        return [
            'total_sent' => (clone $query)->where('status', 'sent')->count(),
            'total_failed' => (clone $query)->where('status', 'failed')->count(),
            'total_pending' => (clone $query)->where('status', 'pending')->count(),
        ];
    }
}
