<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('investments:check-payments')->everyMinute()->withoutOverlapping(10);
Schedule::command('loans:process-interest')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('investments:process-returns')->dailyAt('00:10')->withoutOverlapping();
