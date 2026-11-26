<?php

if (!\Illuminate\Support\Facades\Schema::hasTable("member_notification_deliveries")) {
    return;
}

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


/* NOTIFICATION_SCHEDULE_161_200 */
Schedule::command('notifications:process --limit=50')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('notifications:recover --timeout=15 --limit=200')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

Schedule::command('notifications:health')
    ->everyFiveMinutes()
    ->withoutOverlapping(5);

/*
|--------------------------------------------------------------------------
| System operational monitoring schedule
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Schedule::command('system:monitor')
    ->everyFiveMinutes()
    ->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('system:alerts')
    ->everyFiveMinutes()
    ->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('system:queue-health')
    ->everyFiveMinutes()
    ->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('system:performance-check')
    ->hourly()
    ->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('system:verify-backups')
    ->dailyAt('03:30')
    ->withoutOverlapping();

/*
|--------------------------------------------------------------------------
| I_PHASE_OPERATIONAL_SCHEDULE
|--------------------------------------------------------------------------
| Security, financial integrity and performance monitoring.
*/

\Illuminate\Support\Facades\Schedule::command('system:financial-safety-audit')
    ->dailyAt('04:00')
    ->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('system:benchmark --iterations=50')
    ->dailyAt('04:15')
    ->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('system:send-critical-alerts')
    ->everyFiveMinutes()
    ->withoutOverlapping();


/*
|--------------------------------------------------------------------------
| Security configuration audit
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Schedule::command('system:security-audit')
    ->dailyAt('04:30')
    ->withoutOverlapping();

