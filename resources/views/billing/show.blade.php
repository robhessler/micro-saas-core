@php use App\Billing\Money; @endphp
<x-layouts.app title="Billing">
    <div class="grid gap-6">
        <x-card title="Current plan">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-lg font-semibold">{{ $currentPlan->name }}</p>
                    @if ($subscription)
                        <p class="text-sm text-zinc-600">
                            {{ $subscription->status->label() }}
                            · {{ Money::format($currentPlan->price($subscription->interval)) }} / {{ $subscription->interval }}
                            @if ($subscription->onTrial())
                                · trial ends {{ $subscription->trial_ends_at->toFormattedDateString() }}
                            @elseif ($subscription->cancel_at_period_end)
                                · ends {{ $subscription->current_period_end->toFormattedDateString() }}
                            @else
                                · renews {{ $subscription->current_period_end->toFormattedDateString() }}
                            @endif
                        </p>
                    @else
                        <p class="text-sm text-zinc-600">{{ $currentPlan->description }}</p>
                    @endif
                </div>
                @if ($subscription)
                    @if ($subscription->cancel_at_period_end)
                        <form method="POST" action="{{ route('billing.resume') }}">@csrf <x-button variant="secondary">Keep my subscription</x-button></form>
                    @else
                        <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel at the end of this billing period?')">@csrf <x-button variant="secondary">Cancel subscription</x-button></form>
                    @endif
                @endif
            </div>
        </x-card>

        <div x-data="{ interval: '{{ $subscription?->interval ?? 'month' }}' }">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold">Plans</h2>
                <div class="inline-flex rounded-md border border-zinc-300 bg-white p-0.5 text-sm">
                    <button type="button" @click="interval = 'month'" :class="interval === 'month' ? 'bg-zinc-900 text-white' : ''" class="rounded px-3 py-1">Monthly</button>
                    <button type="button" @click="interval = 'year'" :class="interval === 'year' ? 'bg-zinc-900 text-white' : ''" class="rounded px-3 py-1">Yearly</button>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($plans as $plan)
                    @php($isCurrent = $plan->key === $currentPlan->key)
                    <div @class(['flex flex-col rounded-xl border bg-white p-6 shadow-sm', 'border-zinc-900' => $isCurrent, 'border-zinc-200' => ! $isCurrent])>
                        <h3 class="font-semibold">{{ $plan->name }}</h3>
                        <p class="mt-1 text-sm text-zinc-600">{{ $plan->description }}</p>
                        <p class="mt-4 text-2xl font-semibold">
                            <span x-show="interval === 'month'">{{ Money::format($plan->price('month')) }}<span class="text-sm font-normal text-zinc-500">/mo</span></span>
                            <span x-show="interval === 'year'" x-cloak>{{ Money::format($plan->price('year')) }}<span class="text-sm font-normal text-zinc-500">/yr</span></span>
                        </p>
                        <ul class="mt-4 mb-6 flex-1 space-y-1 text-sm text-zinc-700">
                            @foreach ($plan->features as $feature)
                                <li>✓ {{ $feature }}</li>
                            @endforeach
                        </ul>
                        @unless ($plan->isFree())
                            <form method="POST" action="{{ route('billing.subscribe') }}">
                                @csrf
                                <input type="hidden" name="plan" value="{{ $plan->key }}">
                                <input type="hidden" name="interval" :value="interval" value="month">
                                <x-button class="w-full" :variant="$isCurrent ? 'secondary' : 'primary'">
                                    {{ $isCurrent ? 'Switch billing period' : ($subscription ? 'Switch to '.$plan->name : 'Choose '.$plan->name) }}
                                </x-button>
                            </form>
                        @endunless
                    </div>
                @endforeach
            </div>
        </div>

        <x-card title="Invoices">
            <table class="w-full text-left text-sm">
                <thead class="text-zinc-500"><tr><th class="py-2">Number</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="py-2 font-mono">{{ $invoice->number }}</td>
                            <td>{{ $invoice->created_at->toFormattedDateString() }}</td>
                            <td>{{ Money::format($invoice->total, $invoice->currency) }}</td>
                            <td>
                                @if ($invoice->isOverdue())
                                    <span class="text-red-600">Overdue</span>
                                @else
                                    {{ $invoice->status->label() }}
                                @endif
                            </td>
                            <td class="text-right"><a href="{{ route('billing.invoices.show', $invoice) }}" class="underline">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-zinc-500">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        <x-card title="Billing details" description="Printed on your invoices. Invoices are emailed to the billing email, or to the owner if it's empty." class="max-w-xl">
            <form method="POST" action="{{ route('billing.details') }}">
                @csrf
                @method('PUT')
                <x-input name="billing_name" label="Company name" :value="$organization->billing_name" bag="billingDetails" />
                <x-input name="billing_email" label="Billing email" type="email" :value="$organization->billing_email" bag="billingDetails" />
                <div class="mb-4">
                    <label for="billing_address" class="mb-1 block text-sm font-medium text-zinc-700">Address</label>
                    <textarea id="billing_address" name="billing_address" rows="3" class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">{{ old('billing_address', $organization->billing_address) }}</textarea>
                </div>
                <x-input name="tax_id" label="Tax / VAT number" :value="$organization->tax_id" bag="billingDetails" />
                <x-button>Save details</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.app>
