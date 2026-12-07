@php use App\Billing\Money; @endphp
<x-layouts.admin title="Overview">
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="rounded-xl border border-zinc-200 bg-white p-4">
                <p class="text-sm text-zinc-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @if ($billingEnabled)
            <div class="rounded-xl border border-zinc-200 bg-white p-4">
                <p class="text-sm text-zinc-500">Monthly recurring revenue</p>
                <p class="mt-1 text-2xl font-semibold">{{ Money::format($mrr) }}</p>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4">
                <p class="text-sm text-zinc-500">Collected this month</p>
                <p class="mt-1 text-2xl font-semibold">{{ Money::format((int) $paidThisMonth) }}</p>
            </div>
            <a href="{{ route('admin.invoices.index', ['status' => 'open']) }}" class="rounded-xl border border-zinc-200 bg-white p-4 hover:border-zinc-400">
                <p class="text-sm text-zinc-500">Open invoices</p>
                <p class="mt-1 text-2xl font-semibold">{{ $openInvoices }} <span @class(['text-sm font-normal', 'text-red-600' => $overdueInvoices, 'text-zinc-500' => ! $overdueInvoices])>({{ $overdueInvoices }} overdue)</span></p>
            </a>
        @endif
        <a href="{{ route('admin.jobs') }}" class="rounded-xl border border-zinc-200 bg-white p-4 hover:border-zinc-400">
            <p class="text-sm text-zinc-500">Queue</p>
            <p class="mt-1 text-2xl font-semibold">{{ $pendingJobs }} <span class="text-sm font-normal text-zinc-500">pending</span> · <span @class(['text-red-600' => $failedJobs])>{{ $failedJobs }}</span> <span class="text-sm font-normal text-zinc-500">failed</span></p>
        </a>
    </div>
</x-layouts.admin>
