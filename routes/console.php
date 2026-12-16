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

// Email the admin the minute a post goes live, including scheduled posts when their time comes.
Schedule::command('blog:notify-went-live')
    ->everyMinute()
    ->withoutOverlapping();
