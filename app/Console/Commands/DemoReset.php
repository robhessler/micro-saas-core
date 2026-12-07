<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

#[Signature('demo:reset')]
#[Description('Wipe the database and reload demo data (only when DEMO_MODE=true)')]
class DemoReset extends Command
{
    public const LAST_RESET_KEY = 'demo:last-reset';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->error('Refusing to reset: DEMO_MODE is not true. This command deletes all data.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        $this->call('cache:clear');
        Cache::forever(self::LAST_RESET_KEY, now()->toIso8601String());

        $this->info('Demo data reset.');

        return self::SUCCESS;
    }
}
