<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Checks used by /health and the admin health page.
 */
class Health
{
    public const HEARTBEAT_KEY = 'health:scheduler-heartbeat';

    /**
     * @return array<string, array{ok: bool, message: string}>
     */
    public function run(): array
    {
        return [
            'database' => $this->database(),
            'cache' => $this->cache(),
            'storage' => $this->storage(),
            'scheduler' => $this->scheduler(),
            'queue' => $this->queue(),
        ];
    }

    public function healthy(): bool
    {
        return collect($this->run())->every(fn (array $check) => $check['ok']);
    }

    private function database(): array
    {
        try {
            DB::select('select 1');

            return ['ok' => true, 'message' => 'Connected'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Cannot connect: '.class_basename($e)];
        }
    }

    private function cache(): array
    {
        try {
            Cache::put('health:probe', 1, 10);

            return ['ok' => Cache::get('health:probe') === 1, 'message' => 'Read/write OK'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Cache error: '.class_basename($e)];
        }
    }

    private function storage(): array
    {
        $ok = is_writable(storage_path('app')) && is_writable(storage_path('logs'));
        $free = @disk_free_space(storage_path());
        $message = $ok ? 'Writable' : 'storage/ is not writable';

        if ($free !== false) {
            $message .= sprintf(', %.1f GB free', $free / 1024 ** 3);
            $ok = $ok && $free > 500 * 1024 ** 2;
        }

        return ['ok' => $ok, 'message' => $message];
    }

    private function scheduler(): array
    {
        $last = Cache::get(self::HEARTBEAT_KEY);

        if (! $last) {
            return ['ok' => false, 'message' => 'No heartbeat yet. Is the scheduler running?'];
        }

        $at = Carbon::parse($last);

        return ['ok' => $at->gt(now()->subMinutes(5)), 'message' => 'Last run '.$at->diffForHumans()];
    }

    private function queue(): array
    {
        try {
            $failed = DB::table('failed_jobs')->count();
            $oldest = DB::table('jobs')->whereNull('reserved_at')->min('available_at');
            $stuck = $oldest && $oldest < now()->subMinutes(10)->getTimestamp();

            return [
                'ok' => ! $stuck,
                'message' => ($stuck ? 'Jobs waiting over 10 minutes. Is a worker running? ' : 'Processing. ')."{$failed} failed.",
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Queue tables missing'];
        }
    }
}
