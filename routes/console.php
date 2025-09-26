<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule email campaign processing
Schedule::command('email:process-campaigns')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Schedule attendance cache warming
Schedule::command('attendance:warm-cache')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->runInBackground();

// Schedule export file cleanup
Schedule::call(function () {
    $path = storage_path('app/exports');
    if (File::exists($path)) {
        $files = File::files($path);
        foreach ($files as $file) {
            if ($file->getMTime() < now()->subDay()->timestamp) {
                File::delete($file);
            }
        }
    }
})->daily()->at('04:00');
