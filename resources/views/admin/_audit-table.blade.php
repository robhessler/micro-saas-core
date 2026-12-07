<table class="w-full text-left text-sm">
    <thead class="text-zinc-500"><tr><th class="py-2">When</th><th>Who</th><th>Org</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
    <tbody class="divide-y divide-zinc-100">
        @forelse ($logs as $log)
            <tr class="align-top">
                <td class="py-2 whitespace-nowrap text-zinc-600" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                <td>{{ $log->user?->email ?? 'System' }}</td>
                <td>{{ $log->organization?->name }}</td>
                <td class="font-mono">{{ $log->action }}</td>
                <td class="max-w-md truncate font-mono text-xs text-zinc-600">{{ $log->properties ? json_encode($log->properties) : '' }}</td>
                <td class="text-zinc-500">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-6 text-center text-zinc-500">No activity.</td></tr>
        @endforelse
    </tbody>
</table>
