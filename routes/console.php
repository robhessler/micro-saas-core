<?php

use App\Console\Commands\DemoReset;
use App\Support\Health;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => Cache::forever(Health::HEARTBEAT_KEY, now()->toIso8601String()))
    ->everyMinute()
    ->name('scheduler-heartbeat');

Schedule::command('billing:renew')->hourly()->withoutOverlapping();
Schedule::command('app:backup')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->daily();

// Demo mode: wipe and reseed every DEMO_RESET_MINUTES.
if (config('demo.enabled') && ($minutes = (int) config('demo.reset_every_minutes')) > 0) {
    Schedule::command('demo:reset')
        ->everyMinute()
        ->when(function () use ($minutes) {
            $last = Cache::get(DemoReset::LAST_RESET_KEY);

            return ! $last || Carbon::parse($last)->lte(now()->subMinutes($minutes));
        })
        ->withoutOverlapping();
}
