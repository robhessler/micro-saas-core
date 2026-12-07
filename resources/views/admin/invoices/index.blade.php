<x-layouts.admin title="Invoices">
    <nav class="mb-4 flex gap-2 text-sm">
        @foreach (['open' => 'Open', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void', 'all' => 'All'] as $key => $label)
            <a href="{{ route('admin.invoices.index', ['status' => $key]) }}" @class(['rounded-md px-3 py-1', 'bg-zinc-900 text-white' => $status === $key, 'border border-zinc-300 bg-white' => $status !== $key])>{{ $label }}</a>
        @endforeach
    </nav>
    <x-card>
        @include('admin.invoices._table', ['invoices' => $invoices])
        <div class="mt-4">{{ $invoices->links() }}</div>
    </x-card>
</x-layouts.admin>
