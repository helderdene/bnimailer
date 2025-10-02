<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;


Route::view('/', 'welcome');

Volt::route('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Event routes
Route::middleware(['auth'])->group(function () {
    Route::view('events', 'events.index')->name('events.index');
    Route::view('events/create', 'events.create')->name('events.create');
    Route::view('events/recurring', 'events.recurring-create')->name('events.recurring');
    Route::get('events/{event}', function (App\Models\Event $event) {
        return view('events.show', compact('event'));
    })->name('events.show');
    Route::get('events/{event}/edit', function (App\Models\Event $event) {
        return view('events.edit', compact('event'));
    })->name('events.edit');
    Route::get('events/{event}/participants', function (App\Models\Event $event) {
        return view('events.participants', compact('event'));
    })->name('events.participants');
    Route::get('events/{event}/register', function (App\Models\Event $event) {
        return view('events.register', compact('event'));
    })->name('events.register');
    Route::get('events/{event}/emails', function (App\Models\Event $event) {
        return view('events.emails', compact('event'));
    })->name('events.emails');

    // Export attendance report
    Route::get('events/{event}/attendance-report/export',
        [App\Http\Controllers\EventAttendanceReportController::class, 'export'])
        ->name('events.attendance-report.export');
    Route::view('clients', 'livewire.clients.index')->name('clients.index');
    Route::view('templates', 'templates.index')->name('templates.index');
    Route::view('templates/create', 'templates.create')->name('templates.create');
    Route::get('templates/{id}/edit', function ($id) {
        return view('templates.edit', compact('id'));
    })->name('templates.edit');

    // Campaign routes
    Volt::route('campaigns', 'campaigns.dashboard')->name('campaigns.dashboard');
    Volt::route('campaigns/logs', 'campaigns.email-logs')->name('campaigns.logs');

    // Admin routes
    Route::prefix('admin')->group(function () {
        Route::view('queue-status', 'admin.queue-status')->name('admin.queue-status');
    });
});

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
