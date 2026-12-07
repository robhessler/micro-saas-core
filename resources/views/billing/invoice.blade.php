@php use App\Billing\Money; $seller = config('billing.seller'); $details = $invoice->billing_details ?? []; @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $invoice->number }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-zinc-100 font-sans text-zinc-900 print:bg-white">
    <div class="mx-auto my-8 max-w-3xl print:my-0">
        <div class="mb-4 flex justify-between print:hidden">
            <a href="{{ $backUrl ?? route('billing.show') }}" class="text-sm underline">← Back</a>
            <button onclick="window.print()" class="rounded-md bg-zinc-900 px-3 py-1.5 text-sm text-white">Print / save as PDF</button>
        </div>
        <div class="rounded-xl bg-white p-10 shadow-sm print:shadow-none">
            <div class="flex justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">Invoice</h1>
                    <p class="mt-1 font-mono text-sm text-zinc-600">{{ $invoice->number }}</p>
                </div>
                <div class="text-right text-sm">
                    <p class="font-semibold">{{ $seller['name'] }}</p>
                    @if ($seller['address'])<p class="whitespace-pre-line text-zinc-600">{{ $seller['address'] }}</p>@endif
                    @if ($seller['tax_id'])<p class="text-zinc-600">Tax ID: {{ $seller['tax_id'] }}</p>@endif
                    @if ($seller['email'])<p class="text-zinc-600">{{ $seller['email'] }}</p>@endif
                </div>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-6 text-sm">
                <div>
                    <p class="text-zinc-500">Billed to</p>
                    <p class="font-medium">{{ $details['name'] ?? '' }}</p>
                    @if (! empty($details['address']))<p class="whitespace-pre-line text-zinc-600">{{ $details['address'] }}</p>@endif
                    @if (! empty($details['tax_id']))<p class="text-zinc-600">Tax ID: {{ $details['tax_id'] }}</p>@endif
                    @if (! empty($details['email']))<p class="text-zinc-600">{{ $details['email'] }}</p>@endif
                </div>
                <div class="text-right">
                    <p><span class="text-zinc-500">Issued</span> {{ $invoice->created_at->toFormattedDateString() }}</p>
                    @if ($invoice->due_at)<p><span class="text-zinc-500">Due</span> {{ $invoice->due_at->toFormattedDateString() }}</p>@endif
                    <p><span class="text-zinc-500">Status</span>
                        <span @class(['font-medium', 'text-green-700' => $invoice->status->value === 'paid', 'text-red-600' => $invoice->isOverdue()])>
                            {{ $invoice->isOverdue() ? 'Overdue' : $invoice->status->label() }}
                        </span>
                    </p>
                    @if ($invoice->paid_at)<p><span class="text-zinc-500">Paid</span> {{ $invoice->paid_at->toFormattedDateString() }}</p>@endif
                </div>
            </div>

            <table class="mt-8 w-full text-sm">
                <thead class="border-b border-zinc-200 text-left text-zinc-500">
                    <tr><th class="py-2">Description</th><th class="text-right">Qty</th><th class="text-right">Unit price</th><th class="text-right">Amount</th></tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr class="border-b border-zinc-100">
                            <td class="py-2">{{ $item->description }}</td>
                            <td class="text-right">{{ $item->quantity }}</td>
                            <td class="text-right">{{ Money::format($item->unit_amount, $invoice->currency) }}</td>
                            <td class="text-right">{{ Money::format($item->amount, $invoice->currency) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td colspan="3" class="pt-4 text-right text-zinc-500">Subtotal</td><td class="pt-4 text-right">{{ Money::format($invoice->subtotal, $invoice->currency) }}</td></tr>
                    @if ($invoice->tax > 0)
                        <tr><td colspan="3" class="text-right text-zinc-500">Tax ({{ rtrim(rtrim($invoice->tax_rate, '0'), '.') }}%)</td><td class="text-right">{{ Money::format($invoice->tax, $invoice->currency) }}</td></tr>
                    @endif
                    <tr><td colspan="3" class="pt-2 text-right font-semibold">Total</td><td class="pt-2 text-right font-semibold">{{ Money::format($invoice->total, $invoice->currency) }}</td></tr>
                </tfoot>
            </table>

            @if ($invoice->status->value === 'open' && ($instructions = config("billing.gateways.{$invoice->gateway}.payment_instructions")))
                <div class="mt-8 rounded-md bg-zinc-50 p-4 text-sm">
                    <p class="font-medium">How to pay</p>
                    <p class="whitespace-pre-line text-zinc-600">{{ $instructions }}</p>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
