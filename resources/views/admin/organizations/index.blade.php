<x-layouts.admin title="Organizations">
    <x-search :value="$search" placeholder="Name or slug" />
    <x-card>
        <table class="w-full text-left text-sm">
            <thead class="text-zinc-500"><tr><th class="py-2">Name</th><th>Owner</th><th>Members</th>@if (config('billing.enabled'))<th>Plan</th>@endif<th>Created</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach ($organizations as $organization)
                    <tr>
                        <td class="py-2"><a href="{{ route('admin.organizations.show', $organization) }}" class="font-medium underline">{{ $organization->name }}</a></td>
                        <td>{{ $organization->owner?->email }}</td>
                        <td>{{ $organization->members_count }}</td>
                        @if (config('billing.enabled'))
                            <td>{{ $organization->plan()->name }} @if ($organization->subscription)<span class="text-zinc-500">({{ $organization->subscription->status->label() }})</span>@endif</td>
                        @endif
                        <td class="text-zinc-500">{{ $organization->created_at->toFormattedDateString() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $organizations->links() }}</div>
    </x-card>
</x-layouts.admin>
