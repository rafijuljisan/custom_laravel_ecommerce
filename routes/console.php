<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sitemap:generate')->daily();
Schedule::command('activitylog:clean')->daily();
Schedule::command('orders:release-scheduled')->everyFiveMinutes();
Schedule::command('steadfast:sync-payouts')->hourly();
Schedule::command('steadfast:sync-status')->everyTenMinutes()->withoutOverlapping();
Schedule::command('pathao:sync-status')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('visitors:prune')->dailyAt('03:30');
