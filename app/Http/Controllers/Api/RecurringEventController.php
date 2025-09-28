<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\RecurringEventService;
use App\Services\EventModificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class RecurringEventController extends Controller
{
    protected RecurringEventService $recurringService;
    protected EventModificationService $modificationService;

    public function __construct(
        RecurringEventService $recurringService,
        EventModificationService $modificationService
    ) {
        $this->recurringService = $recurringService;
        $this->modificationService = $modificationService;
    }

    /**
     * Create recurring events based on specified pattern.
     */
    public function createRecurring(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'event_date' => 'required|date|after:today',
            'recurrence_pattern' => ['required', Rule::in(['weekly', 'bi-weekly', 'monthly'])],
            'recurrence_end_date' => 'nullable|date|after:event_date',
            'description' => 'nullable|string|max:1000',
            'meeting_link' => 'nullable|url|max:500',
            'event_time' => 'required|date_format:H:i',
            'timezone' => 'required|string',
        ]);

        // Ensure the date is a Tuesday
        $eventDate = Carbon::parse($validated['event_date']);
        if (!$eventDate->isTuesday()) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => ['event_date' => ['Event date must be a Tuesday']],
            ], 422);
        }

        // Check maximum recurrences
        if ($validated['recurrence_end_date']) {
            $endDate = Carbon::parse($validated['recurrence_end_date']);
            $dates = $this->recurringService->calculateRecurringDates(
                $eventDate,
                $endDate,
                $validated['recurrence_pattern']
            );

            if ($dates->count() > 52) {
                return response()->json([
                    'message' => 'Maximum 52 occurrences allowed for recurring events',
                ], 422);
            }
        }

        try {
            // Create parent event
            $parentEvent = Event::create([
                'name' => $validated['title'],
                'event_date' => $validated['event_date'],
                'event_time' => $validated['event_time'] . ':00',
                'timezone' => $validated['timezone'],
                'meeting_link' => $validated['meeting_link'] ?? null,
                'description' => $validated['description'] ?? null,
                'recurrence_pattern' => $validated['recurrence_pattern'],
                'recurrence_end_date' => $validated['recurrence_end_date'] ?? null,
                'status' => 'active',
                'email_campaign_enabled' => true,
            ]);

            // Create recurring events
            $childEvents = $this->recurringService->createRecurringEvents($parentEvent);

            return response()->json([
                'message' => 'Recurring events created successfully',
                'data' => [
                    'parent_event' => $parentEvent,
                    'child_events' => $childEvents,
                    'total_events' => $childEvents->count() + 1,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create recurring events',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Modify existing event with participant notification.
     */
    public function modifyEvent(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'event_date' => 'nullable|date|after:today',
            'event_time' => 'nullable|date_format:H:i',
            'description' => 'nullable|string|max:1000',
            'meeting_link' => 'nullable|url|max:500',
            'notify_participants' => 'boolean',
        ]);

        // Check if event is cancelled
        if ($event->is_cancelled) {
            return response()->json([
                'message' => 'Cannot modify a cancelled event',
            ], 409);
        }

        // Ensure Tuesday if date is being changed
        if (isset($validated['event_date'])) {
            $newDate = Carbon::parse($validated['event_date']);
            if (!$newDate->isTuesday()) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => ['event_date' => ['Event date must be a Tuesday']],
                ], 422);
            }
        }

        // Prepare modifications
        $modifications = array_filter([
            'name' => $validated['title'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
            'event_time' => isset($validated['event_time']) ? $validated['event_time'] . ':00' : null,
            'description' => $validated['description'] ?? null,
            'meeting_link' => $validated['meeting_link'] ?? null,
        ]);

        if (empty($modifications)) {
            return response()->json([
                'message' => 'No modifications provided',
            ], 400);
        }

        try {
            $notifyParticipants = $validated['notify_participants'] ?? true;
            $result = $this->modificationService->modifyEvent($event, $modifications, $notifyParticipants);

            if (!$result) {
                return response()->json([
                    'message' => 'Failed to modify event due to validation errors',
                ], 422);
            }

            return response()->json([
                'message' => 'Event modified successfully',
                'data' => $event->fresh(),
                'participants_notified' => $notifyParticipants && $event->clients()->exists(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to modify event',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel event and notify participants.
     */
    public function cancelEvent(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:500',
            'notify_participants' => 'boolean',
        ]);

        if ($event->is_cancelled) {
            return response()->json([
                'message' => 'Event already cancelled',
            ], 409);
        }

        try {
            $notifyParticipants = $validated['notify_participants'] ?? true;
            $result = $this->modificationService->cancelEvent(
                $event,
                $validated['reason'],
                $notifyParticipants
            );

            if (!$result) {
                return response()->json([
                    'message' => 'Failed to cancel event',
                ], 500);
            }

            return response()->json([
                'message' => 'Event cancelled successfully',
                'data' => $event->fresh(),
                'participants_notified' => $notifyParticipants && $event->clients()->exists(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel event',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}