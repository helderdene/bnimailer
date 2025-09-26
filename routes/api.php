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

    // Attendance export API endpoints
    Route::prefix('attendance')->group(function () {
        Route::get('/export', [App\Http\Controllers\AttendanceExportController::class, 'export']);
        Route::get('/export/status/{jobId}', [App\Http\Controllers\AttendanceExportController::class, 'status']);
        Route::get('/analytics/export', [App\Http\Controllers\AttendanceExportController::class, 'exportAnalytics']);
    });
});