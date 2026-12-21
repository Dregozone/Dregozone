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

// Email the admin when a scheduled post goes live. A post published now is emailed about
// straight away (BlogPost::booted), so this only has to catch scheduled posts: hourly, so the
// app and its database can sleep between runs. The lock expires after 10 minutes, so a run cut
// off part-way can't hold the next ones back for a day.
Schedule::command('blog:notify-went-live')
    ->hourly()
    ->withoutOverlapping(10);
