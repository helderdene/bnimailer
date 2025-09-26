<?php

use App\Http\Controllers\Api\EmailCampaignController;
use App\Http\Controllers\Api\EmailLogController;
use App\Http\Controllers\Api\EventAttendanceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth')->get('/user', function (Request $request) {
    return $request->user();
});

// Email Campaign Routes
Route::middleware('auth')->group(function () {
    // Email Campaigns
    Route::get('/email-campaigns', [EmailCampaignController::class, 'index']);
    Route::post('/email-campaigns/{campaign}/process', [EmailCampaignController::class, 'process']);
    Route::get('/email-campaigns/{campaign}/preview', [EmailCampaignController::class, 'preview']);
    Route::delete('/email-campaigns/{campaign}', [EmailCampaignController::class, 'destroy']);

    // Email Logs
    Route::get('/email-logs', [EmailLogController::class, 'index']);
    Route::get('/email-logs/{emailLog}', [EmailLogController::class, 'show']);

    // Event Attendance
    Route::post('/events/{event}/record-attendance', [EventAttendanceController::class, 'recordAttendance']);

    // Attendance API endpoints with rate limiting
    Route::prefix('attendance')->name('api.attendance.')->middleware('throttle:60,1')->group(function () {
        // History and analytics
        Route::get('/history', [App\Http\Controllers\Api\AttendanceApiController::class, 'history'])->name('history');
        Route::get('/analytics', [App\Http\Controllers\Api\AttendanceApiController::class, 'analytics'])->name('analytics');

        // Participants
        Route::get('/participants/{event}', [App\Http\Controllers\Api\AttendanceApiController::class, 'participants'])->name('participants');
        Route::get('/participant/{client}/history', [App\Http\Controllers\Api\AttendanceApiController::class, 'participantHistory'])->name('participant.history');

        // Export endpoints (lower rate limit for resource-intensive operations)
        Route::post('/export', [App\Http\Controllers\Api\AttendanceApiController::class, 'export'])->name('export')->middleware('throttle:10,1');
        Route::get('/export/status/{jobId}', [App\Http\Controllers\Api\AttendanceApiController::class, 'exportStatus'])->name('export.status');
        Route::get('/export/download', [App\Http\Controllers\AttendanceExportController::class, 'download'])->name('export.download');
    });
});