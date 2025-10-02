<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Users can view their own events (handled by global scope)
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can manage clients for this event.
     */
    public function manageClients(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can update attendance for this event.
     */
    public function updateAttendance(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can send emails for this event.
     */
    public function sendEmails(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }

    /**
     * Determine whether the user can export attendance report for this event.
     */
    public function exportReport(User $user, Event $event): bool
    {
        return $event->belongsToUser($user);
    }
}