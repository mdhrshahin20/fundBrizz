<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Publish scheduled campaigns as their time arrives.
Schedule::command('campaigns:publish-scheduled')->everyMinute()->withoutOverlapping();

// Send marketing broadcasts whose scheduled time has arrived.
Schedule::command('broadcasts:send-scheduled')->everyMinute()->withoutOverlapping();

// Enrol donors and drip due marketing-automation steps.
Schedule::command('automations:run')->hourly()->withoutOverlapping();

// Charge due recurring donations (and run dunning) once a day.
Schedule::command('donations:process-recurring')->dailyAt('06:00')->withoutOverlapping();

// Suspend workspaces whose trial expired without a subscription.
Schedule::command('trials:process')->dailyAt('07:00')->withoutOverlapping();
