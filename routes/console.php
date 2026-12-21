<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Schedule notifications (deadline reminders H-1, calendar announcements H-3)
Schedule::command('notifications:schedule')
    ->dailyAt('06:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->timezone('Asia/Jakarta')
    ->description('Send scheduled notifications for deadlines and announcements');

// Check for scheduled promotions every minute
Schedule::command('promotion:execute-scheduled')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer()
    ->timezone('Asia/Jakarta')
    ->description('Execute scheduled academic promotions');

// Reconcile pending or abandoned Paywuz digital payments safely
Schedule::command('paywuz:reconcile --cancel-abandoned')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->onOneServer()
    ->timezone('Asia/Jakarta')
    ->description('Reconcile pending/abandoned Paywuz digital payments');
