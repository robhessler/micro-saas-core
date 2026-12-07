@php use App\Billing\Money; @endphp
<table class="w-full text-left text-sm">
    <thead class="text-zinc-500"><tr><th class="py-2">Number</th><th>Organization</th><th>Total</th><th>Due</th><th>Status</th><th></th></tr></thead>
    <tbody class="divide-y divide-zinc-100">
        @forelse ($invoices as $invoice)
            <tr class="align-middle">
                <td class="py-2 font-mono"><a href="{{ route('admin.invoices.show', $invoice) }}" class="underline">{{ $invoice->number }}</a></td>
                <td><a href="{{ route('admin.organizations.show', $invoice->organization_id) }}" class="underline">{{ $invoice->organization?->name }}</a></td>
                <td>{{ Money::format($invoice->total, $invoice->currency) }}</td>
                <td>{{ $invoice->due_at?->toFormattedDateString() }}</td>
                <td>
                    @if ($invoice->isOverdue())<span class="text-red-600">Overdue</span>@else{{ $invoice->status->label() }}@endif
                    @if ($invoice->payment_reference)<span class="text-xs text-zinc-500">· {{ $invoice->payment_reference }}</span>@endif
                </td>
                <td class="text-right">
                    @if ($invoice->status->value === 'open')
                        <div class="flex items-center justify-end gap-2">
                            <form method="POST" action="{{ route('admin.invoices.paid', $invoice) }}" class="flex gap-1">
                                @csrf
                                <input name="reference" placeholder="Payment ref" class="w-28 rounded border border-zinc-300 px-2 py-1 text-xs">
                                <button class="rounded bg-zinc-900 px-2 py-1 text-xs text-white">Mark paid</button>
                            </form>
                            <form method="POST" action="{{ route('admin.invoices.void', $invoice) }}" onsubmit="return confirm('Void {{ $invoice->number }}?')">@csrf <button class="text-xs text-red-600 underline">Void</button></form>
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-6 text-center text-zinc-500">No invoices.</td></tr>
        @endforelse
    </tbody>
</table>
