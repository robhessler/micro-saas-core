<x-layouts.admin :title="$user->name">
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card title="Account">
            <dl class="grid grid-cols-3 gap-y-2 text-sm">
                <dt class="text-zinc-500">Email</dt><dd class="col-span-2">{{ $user->email }}</dd>
                <dt class="text-zinc-500">Verified</dt><dd class="col-span-2">{{ $user->email_verified_at?->toDayDateTimeString() ?? 'No' }}</dd>
                <dt class="text-zinc-500">2FA</dt><dd class="col-span-2">{{ $user->two_factor_confirmed_at ? 'On' : 'Off' }}</dd>
                <dt class="text-zinc-500">Joined</dt><dd class="col-span-2">{{ $user->created_at->toDayDateTimeString() }}</dd>
                <dt class="text-zinc-500">Admin</dt><dd class="col-span-2">{{ $user->is_admin ? 'Yes' : 'No' }}</dd>
            </dl>
            <div class="mt-4 flex gap-2">
                @unless ($user->is_admin || $user->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.impersonate', $user) }}">@csrf <x-button>Sign in as {{ $user->name }}</x-button></form>
                @endunless
                @unless ($user->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.toggle-admin', $user) }}" onsubmit="return confirm('Change admin access for {{ $user->email }}?')">@csrf
                        <x-button variant="secondary">{{ $user->is_admin ? 'Remove admin' : 'Make admin' }}</x-button>
                    </form>
                @endunless
            </div>
        </x-card>
        <x-card title="Organizations">
            <ul class="divide-y divide-zinc-100 text-sm">
                @forelse ($user->organizations as $organization)
                    <li class="flex justify-between py-2"><a href="{{ route('admin.organizations.show', $organization) }}" class="underline">{{ $organization->name }}</a><span class="text-zinc-500">{{ $organization->pivot->role->label() }}</span></li>
                @empty
                    <li class="py-2 text-zinc-500">None</li>
                @endforelse
            </ul>
        </x-card>
    </div>
    <x-card title="Recent activity" class="mt-6">
        @include('admin._audit-table', ['logs' => $activity])
    </x-card>
</x-layouts.admin>
