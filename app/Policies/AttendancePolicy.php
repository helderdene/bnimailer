<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Event;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttendancePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view attendance history
     */
    public function viewHistory(User $user): bool
    {
        // All authenticated users can view attendance history
        return true;
    }

    /**
     * Determine whether the user can view attendance analytics
     */
    public function viewAnalytics(User $user): bool
    {
        // All authenticated users can view analytics
        return true;
    }

    /**
     * Determine whether the user can export attendance data
     */
    public function export(User $user): bool
    {
        // All authenticated users can export data
        // In a real application, you might restrict this to certain roles
        return true;
    }

    /**
     * Determine whether the user can view participants for an event
     */
    public function viewParticipants(User $user, Event $event): bool
    {
        // Check if user has access to this event
        // For now, all authenticated users can view any event's participants
        return true;
    }

    /**
     * Determine whether the user can update attendance status
     */
    public function updateAttendance(User $user, Event $event): bool
    {
        // Check if event is in the past (completed)
        if ($event->status !== 'completed') {
            return false;
        }

        // All authenticated users can update attendance for completed events
        return true;
    }
}