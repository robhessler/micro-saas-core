<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\Audit;
use App\Support\Health;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function jobs(): View
    {
        return view('admin.jobs', [
            'failed' => DB::table('failed_jobs')->orderByDesc('id')->limit(100)->get(),
            'pending' => DB::table('jobs')->count(),
        ]);
    }

    public function retryJob(string $uuid): RedirectResponse
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        Audit::log('admin.job_retried', null, ['uuid' => $uuid]);

        return back()->with('status', 'Job pushed back onto the queue.');
    }

    public function forgetJob(string $uuid): RedirectResponse
    {
        Artisan::call('queue:forget', ['id' => $uuid]);
        Audit::log('admin.job_deleted', null, ['uuid' => $uuid]);

        return back()->with('status', 'Failed job deleted.');
    }

    public function audit(Request $request): View
    {
        $logs = AuditLog::with(['user', 'organization'])
            ->when($request->string('action')->toString(), fn ($q, $action) => $q->where('action', 'like', $action.'%'))
            ->latest('id')
            ->paginate(100)
            ->withQueryString();

        return view('admin.audit', ['logs' => $logs]);
    }

    public function logs(): View
    {
        $file = storage_path('logs/laravel.log');
        $lines = [];

        if (is_readable($file)) {
            $handle = fopen($file, 'r');
            fseek($handle, max(0, filesize($file) - 200_000));
            $lines = array_slice(explode("\n", (string) stream_get_contents($handle)), -400);
            fclose($handle);
        }

        return view('admin.logs', ['lines' => $lines, 'file' => $file]);
    }

    public function health(Health $health): View
    {
        return view('admin.health', ['checks' => $health->run()]);
    }
}
