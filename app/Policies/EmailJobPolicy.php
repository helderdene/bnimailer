<?php

namespace App\Policies;

use App\Models\EmailJob;
use App\Models\User;

class EmailJobPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EmailJob $emailJob): bool
    {
        return $emailJob->belongsToUser($user);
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
    public function update(User $user, EmailJob $emailJob): bool
    {
        return $emailJob->belongsToUser($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EmailJob $emailJob): bool
    {
        return $emailJob->belongsToUser($user);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, EmailJob $emailJob): bool
    {
        return $emailJob->belongsToUser($user);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, EmailJob $emailJob): bool
    {
        return $emailJob->belongsToUser($user);
    }

    /**
     * Determine whether the user can retry the job.
     */
    public function retry(User $user, EmailJob $emailJob): bool
    {
        return $emailJob->belongsToUser($user) && $emailJob->status === 'failed';
    }

    /**
     * Determine whether the user can cancel the job.
     */
    public function cancel(User $user, EmailJob $emailJob): bool
    {
        return $emailJob->belongsToUser($user) && $emailJob->status === 'pending';
    }
}