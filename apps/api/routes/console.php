<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('workos:deadline-reminders')->hourly()->withoutOverlapping();
Schedule::command('workos:account-reminders')->hourly()->withoutOverlapping();
Schedule::command('workos:sync-schedule')->hourly()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
