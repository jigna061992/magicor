<?php

use Illuminate\Support\Facades\Schedule;

// Needs `php artisan schedule:work` (local) or a cron entry that runs `php artisan schedule:run` every minute (server).
Schedule::command('referral-incentive:distribute')
    ->dailyAt('00:05')->timezone(config('magicor.incentive_timezone'))
    ->withoutOverlapping()->onOneServer();

Schedule::command('value-back:distribute')
    ->dailyAt('00:10')->timezone(config('magicor.incentive_timezone'))
    ->withoutOverlapping()->onOneServer();

Schedule::command('royalty:distribute')
    ->weeklyOn(1, '00:15')->timezone(config('magicor.incentive_timezone'))   // Monday
    ->withoutOverlapping()->onOneServer();

Schedule::command('salary:distribute')
    ->monthlyOn(1, '00:20')->timezone(config('magicor.incentive_timezone'))
    ->withoutOverlapping()->onOneServer();

Schedule::command('company-share:move')
    ->dailyAt('00:25')->timezone(config('magicor.incentive_timezone'))
    ->withoutOverlapping()->onOneServer();
