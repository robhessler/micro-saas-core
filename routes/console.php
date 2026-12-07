<?php

use App\Support\Health;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => Cache::forever(Health::HEARTBEAT_KEY, now()->toIso8601String()))
    ->everyMinute()
    ->name('scheduler-heartbeat');

Schedule::command('billing:renew')->hourly()->withoutOverlapping();
Schedule::command('app:backup')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->daily();
