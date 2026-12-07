<x-layouts.admin title="Jobs">
    <p class="mb-4 text-sm text-zinc-600">{{ $pending }} job(s) waiting in the queue. Failed jobs are kept for 30 days.</p>
    <x-card title="Failed jobs">
        <table class="w-full text-left text-sm">
            <thead class="text-zinc-500"><tr><th class="py-2">Failed</th><th>Job</th><th>Error</th><th></th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($failed as $job)
                    @php($payload = json_decode($job->payload, true))
                    <tr class="align-top">
                        <td class="py-2 whitespace-nowrap text-zinc-600">{{ \Illuminate\Support\Carbon::parse($job->failed_at)->diffForHumans() }}</td>
                        <td class="font-mono text-xs">{{ $payload['displayName'] ?? 'Unknown' }}</td>
                        <td class="max-w-lg"><details><summary class="cursor-pointer truncate text-xs text-red-700">{{ \Illuminate\Support\Str::before($job->exception, "\n") }}</summary><pre class="mt-2 max-h-64 overflow-auto text-xs">{{ $job->exception }}</pre></details></td>
                        <td class="text-right whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.jobs.retry', $job->uuid) }}" class="inline">@csrf <button class="text-xs underline">Retry</button></form>
                            <form method="POST" action="{{ route('admin.jobs.forget', $job->uuid) }}" class="inline">@csrf @method('DELETE') <button class="ml-2 text-xs text-red-600 underline">Delete</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-zinc-500">No failed jobs.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
</x-layouts.admin>
