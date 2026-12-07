<x-layouts.admin title="Audit log">
    <form method="GET" class="mb-4 flex gap-2">
        <input name="action" value="{{ request('action') }}" placeholder="Filter by action, e.g. billing." class="w-72 rounded-md border border-zinc-300 px-3 py-1.5 text-sm">
        <x-button variant="secondary">Filter</x-button>
    </form>
    <x-card>
        @include('admin._audit-table', ['logs' => $logs])
        <div class="mt-4">{{ $logs->links() }}</div>
    </x-card>
</x-layouts.admin>
