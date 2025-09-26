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
        Route::view('/{event}', 'events.show')->name('show');
        Route::view('/{event}/register', 'events.register')->name('register');
        Route::view('/{event}/participants', 'events.participants')->name('participants');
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
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
