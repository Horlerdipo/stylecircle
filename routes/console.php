<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('vto:reconcile')->everyMinute()->withoutOverlapping();
Schedule::command('groups:expire')->hourly();
Schedule::command('vto:purge-results')->hourly();
