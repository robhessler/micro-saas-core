@php use App\Billing\Money; @endphp
<x-layouts.admin :title="$organization->name">
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="Members">
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($organization->members as $member)
                    <li class="flex justify-between py-2"><a href="{{ route('admin.users.show', $member) }}" class="underline">{{ $member->name }} · {{ $member->email }}</a><span class="text-zinc-500">{{ $member->pivot->role->label() }}</span></li>
                @endforeach
            </ul>
        </x-card>
        @if (config('billing.enabled'))
            <x-card title="Subscriptions">
                <ul class="divide-y divide-zinc-100 text-sm">
                    @forelse ($organization->subscriptions->sortByDesc('id') as $subscription)
                        <li class="py-2">{{ $subscription->planDetails()->name }} ({{ $subscription->interval }}ly) · {{ $subscription->status->label() }}
                            <span class="text-zinc-500">· {{ $subscription->current_period_start?->toFormattedDateString() }} – {{ $subscription->current_period_end?->toFormattedDateString() }}{{ $subscription->cancel_at_period_end ? ' · cancels at period end' : '' }}</span></li>
                    @empty
                        <li class="py-2 text-zinc-500">Free plan, never subscribed.</li>
                    @endforelse
                </ul>
            </x-card>
        @endif
    </div>
    @if (config('billing.enabled'))
        <x-card title="Invoices" class="mt-6">
            @include('admin.invoices._table', ['invoices' => $invoices])
        </x-card>
    @endif
    <x-card title="Recent activity" class="mt-6">
        @include('admin._audit-table', ['logs' => $activity])
    </x-card>
</x-layouts.admin>
