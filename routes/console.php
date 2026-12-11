<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('monitors:dispatch-due')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('monitors:rollup-hourly')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('monitors:rollup-daily')
    ->hourlyAt(5)
    ->withoutOverlapping();

Schedule::command('monitors:purge')
    ->dailyAt('03:15')
    ->withoutOverlapping();