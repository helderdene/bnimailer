<?php

use App\Http\Controllers\Api\EmailCampaignController;
use App\Http\Controllers\Api\EmailLogController;
use App\Http\Controllers\Api\EmailAnalyticsController;
use App\Http\Controllers\Api\EmailTemplateController;
use App\Http\Controllers\Api\EventAttendanceController;
use App\Http\Controllers\Api\RecurringEventController;
use App\Http\Controllers\Api\TemplateController;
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

    // Recurring Events API
    Route::prefix('events')->name('api.events.')->group(function () {
        Route::post('/recurring', [RecurringEventController::class, 'createRecurring'])->name('recurring.create');
        Route::put('/{event}/modify', [RecurringEventController::class, 'modifyEvent'])->name('modify');
        Route::post('/{event}/cancel', [RecurringEventController::class, 'cancelEvent'])->name('cancel');
    });

    // Email Analytics API
    Route::prefix('analytics')->name('api.analytics.')->group(function () {
        Route::get('/global', [EmailAnalyticsController::class, 'globalStatistics'])->name('global');
        Route::get('/event/{event}', [EmailAnalyticsController::class, 'eventStatistics'])->name('event');
        Route::get('/campaign/{campaign}', [EmailAnalyticsController::class, 'campaignStatistics'])->name('campaign');
        Route::get('/participant/{client}', [EmailAnalyticsController::class, 'participantEngagement'])->name('participant');
        Route::post('/track/open', [EmailAnalyticsController::class, 'trackOpen'])->name('track.open');
        Route::post('/track/click', [EmailAnalyticsController::class, 'trackClick'])->name('track.click');
        Route::post('/track/delivery', [EmailAnalyticsController::class, 'trackDelivery'])->name('track.delivery');
        Route::post('/report', [EmailAnalyticsController::class, 'generateReport'])->name('report');
        Route::get('/performance-by-time', [EmailAnalyticsController::class, 'performanceByTime'])->name('performance-by-time');
        Route::get('/by-type', [EmailAnalyticsController::class, 'statisticsByType'])->name('by-type');
        Route::get('/top-performing', [EmailAnalyticsController::class, 'topPerformingEmails'])->name('top-performing');
        Route::get('/failed', [EmailAnalyticsController::class, 'failedEmails'])->name('failed');
        Route::post('/clear-cache', [EmailAnalyticsController::class, 'clearCache'])->name('clear-cache');
    });

    // Email Templates API (User-specific template management)
    Route::prefix('templates')->name('api.templates.')->group(function () {
        Route::get('/', [TemplateController::class, 'index'])->name('index');
        Route::get('/variables', [TemplateController::class, 'variables'])->name('variables');
        Route::get('/types', [TemplateController::class, 'types'])->name('types');
        Route::get('/type/{type}', [TemplateController::class, 'getByType'])->name('by-type');
        Route::post('/type/{type}/customize', [TemplateController::class, 'customize'])->name('customize');
        Route::post('/type/{type}/reset', [TemplateController::class, 'resetToDefault'])->name('reset');
        Route::post('/type/{type}/preview', [TemplateController::class, 'preview'])->name('preview');
        Route::post('/type/{type}/send-test', [TemplateController::class, 'sendTest'])->name('send-test');
        Route::post('/{templateId}/clone', [TemplateController::class, 'clone'])->name('clone');
        Route::post('/{templateId}/toggle-status', [TemplateController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/validate', [TemplateController::class, 'validate'])->name('validate');
    });

    // Legacy Email Templates API (if needed for backward compatibility)
    Route::prefix('email-templates')->name('api.email-templates.')->group(function () {
        Route::get('/', [EmailTemplateController::class, 'index'])->name('index');
        Route::get('/{template}', [EmailTemplateController::class, 'show'])->name('show');
        Route::post('/', [EmailTemplateController::class, 'store'])->name('store');
        Route::put('/{template}', [EmailTemplateController::class, 'update'])->name('update');
        Route::delete('/{template}', [EmailTemplateController::class, 'destroy'])->name('destroy');
    });

    // Attendance Report Export API
    Route::get('/events/{event}/attendance-report/status', [App\Http\Controllers\EventAttendanceReportController::class, 'checkStatus'])
        ->name('api.events.attendance-report.status');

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