<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:expire')->everyFiveMinutes();

// Cobro por minuto (también hay heartbeat desde el frontend para demo)
Schedule::call(function () {
    app(\App\Services\Video\VideoBillingService::class)->billDueSessions();
})->everyMinute();
