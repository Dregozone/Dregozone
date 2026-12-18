<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('contact:remind-unanswered')
    ->dailyAt('08:45')
    ->timezone('Europe/London');

// Nightly database backup, emailed to BACKUP_RECIPIENT_EMAIL. Needs `php artisan schedule:run`
// in the server's cron every minute, like everything else here.
Schedule::command('backup:email-db')
    ->dailyAt('03:15')
    ->timezone('Europe/London')
    ->onOneServer()
    ->withoutOverlapping();

// Email the admin the minute a post goes live, including scheduled posts when their time comes.
Schedule::command('blog:notify-went-live')
    ->everyMinute()
    ->withoutOverlapping();
