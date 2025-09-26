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
