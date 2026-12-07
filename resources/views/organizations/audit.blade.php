<x-layouts.app :title="$organization->name">
    @include('organizations._nav')
    <x-card>
        <form method="GET" class="mb-4 flex gap-2">
            <input name="action" value="{{ request('action') }}" placeholder="Filter by action, e.g. member." class="w-64 rounded-md border border-zinc-300 px-3 py-1.5 text-sm">
            <x-button variant="secondary">Filter</x-button>
        </form>
        <table class="w-full text-left text-sm">
            <thead class="text-zinc-500">
                <tr><th class="py-2">When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="py-2 whitespace-nowrap text-zinc-600" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                        <td>{{ $log->user?->name ?? 'System' }}</td>
                        <td class="font-mono">{{ $log->action }}</td>
                        <td class="font-mono text-xs text-zinc-600">{{ $log->properties ? json_encode($log->properties) : '' }}</td>
                        <td class="text-zinc-500">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-zinc-500">No activity yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $logs->links() }}</div>
    </x-card>
</x-layouts.app>
