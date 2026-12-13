<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vehicle tracking housekeeping (needs `php artisan schedule:run` every minute on the server).
Schedule::command('gps:check-offline')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('gps:prune')->dailyAt('03:00');

// Push expiry alerts (licences, visas, permits, vehicle docs, overdue invoices) to staff.
Schedule::command('notifications:expiry-alerts')->dailyAt('07:00')->timezone('Africa/Dar_es_Salaam');

// Nag on-duty drivers who haven't submitted their 3 daily vehicle inspections yet,
// every 30 minutes within each window. Times are East Africa Time (the business's
// timezone) — app.timezone is UTC, so ->timezone() must be explicit or these fire 3h off.
Schedule::command('inspections:remind pre_trip')->between('06:00', '09:00')->everyThirtyMinutes()->timezone('Africa/Dar_es_Salaam');
Schedule::command('inspections:remind periodic')->between('12:00', '14:00')->everyThirtyMinutes()->timezone('Africa/Dar_es_Salaam');
Schedule::command('inspections:remind post_trip')->between('18:00', '22:00')->everyThirtyMinutes()->timezone('Africa/Dar_es_Salaam');
