<?php

use Illuminate\Support\Facades\Route;
use Laravel\WorkOS\Http\Middleware\ValidateSessionWithWorkOS;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth',
    ValidateSessionWithWorkOS::class,
])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // Event management routes
    Route::prefix('events')->name('events.')->group(function () {
        Route::view('/', 'events.index')->name('index');
        Route::view('/create', 'events.create')->name('create');
        Route::view('/recurring', 'events.recurring-create')->name('recurring.create');
        Route::view('/attendance', 'events-attendance')->name('attendance');
        Route::get('/{event}', function (\App\Models\Event $event) {
            return view('events.show', ['event' => $event]);
        })->name('show');
        Route::get('/{event}/edit', function (\App\Models\Event $event) {
            return view('events.edit', ['event' => $event]);
        })->name('edit');
        Route::get('/{event}/register', function (\App\Models\Event $event) {
            return view('events.register', ['event' => $event]);
        })->name('register');
        Route::get('/{event}/participants', function (\App\Models\Event $event) {
            return view('events.participants', ['event' => $event]);
        })->name('participants');
        Route::get('/{event}/emails', function (\App\Models\Event $event) {
            return view('events.emails', ['event' => $event]);
        })->name('emails');
        Route::get('/{event}/participants/export', function ($eventId) {
            $event = \App\Models\Event::findOrFail($eventId);
            $service = app(\App\Services\ParticipantService::class);
            $csv = $service->exportToCsv($event);

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="participants-'.$event->id.'.csv"',
            ]);
        })->name('participants.export');
    });

    // Email campaign routes
    Route::prefix('campaigns')->name('campaigns.')->group(function () {
        Route::view('/', 'campaigns-dashboard')->name('dashboard');
        Route::view('/logs', 'campaigns-logs')->name('logs');
    });

    // Email templates routes
    Route::prefix('templates')->name('templates.')->group(function () {
        Route::view('/', 'templates.index')->name('index');
        Route::view('/create', 'templates.create')->name('create');
        Route::view('/{id}/edit', 'templates.edit')->name('edit');
    });

    // Email analytics routes
    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::view('/', 'analytics.dashboard')->name('dashboard');
    });

    // Attendance routes
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::view('/history', 'attendance-history')->name('history');
        Route::view('/analytics', 'attendance-analytics')->name('analytics');

        // Export routes
        Route::get('/export/csv', [App\Http\Controllers\AttendanceExportController::class, 'exportCsv'])->name('export.csv');
        Route::get('/export/pdf', [App\Http\Controllers\AttendanceExportController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/export/participants/{event}', [App\Http\Controllers\AttendanceExportController::class, 'exportParticipants'])->name('export.participants');
        Route::get('/export/download', [App\Http\Controllers\AttendanceExportController::class, 'download'])->name('export.download');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
