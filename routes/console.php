<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shared-hosting: invoke schedule:run once per minute from cron. Queue work is bounded.
Schedule::command('operations:heartbeat')->everyMinute()->withoutOverlapping(1)->runInBackground(false);
Schedule::command('queue:work database --stop-when-empty --max-time=50 --timeout=40 --tries=3')
    ->everyMinute()->withoutOverlapping(1)->runInBackground(false);
Schedule::command('schedules:generate --days=30')->dailyAt('01:00')->withoutOverlapping(30)->runInBackground(false);
Schedule::command('archive:run --limit=100')->monthlyOn(1, '02:00')->withoutOverlapping(30)->runInBackground(false);
