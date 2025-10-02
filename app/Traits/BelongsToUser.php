<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToUser
{
    /**
     * Boot the trait and add global scope
     */
    protected static function bootBelongsToUser(): void
    {
        // Add global scope to filter by authenticated user
        static::addGlobalScope('user', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where($builder->getModel()->getTable() . '.user_id', Auth::id());
            } else {
                // If no user is authenticated, return no results
                $builder->whereRaw('1 = 0');
            }
        });

        // Automatically set user_id when creating
        static::creating(function (Model $model) {
            if (!$model->user_id && Auth::check()) {
                $model->user_id = Auth::id();
            }
        });
    }

    /**
     * Get the user that owns the model.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get records for a specific user
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->withoutGlobalScope('user')
                     ->where($this->getTable() . '.user_id', $user->id);
    }

    /**
     * Scope to get records for all users (bypass global scope)
     */
    public function scopeWithAllUsers(Builder $query): Builder
    {
        return $query->withoutGlobalScope('user');
    }

    /**
     * Scope to get records for the currently authenticated user
     * (useful when you want to be explicit)
     */
    public function scopeForCurrentUser(Builder $query): Builder
    {
        if (Auth::check()) {
            return $query->withoutGlobalScope('user')
                         ->where($this->getTable() . '.user_id', Auth::id());
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Check if the model belongs to the given user
     */
    public function belongsToUser(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Check if the model belongs to the currently authenticated user
     */
    public function belongsToCurrentUser(): bool
    {
        return Auth::check() && $this->user_id === Auth::id();
    }
}