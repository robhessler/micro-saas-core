<x-layouts.app :title="$organization->name">
    @include('organizations._nav')
    <div class="grid max-w-3xl gap-6">
        @can('organization.update', $organization)
            <x-card title="Details">
                <form method="POST" action="{{ route('organizations.update') }}" class="flex items-end gap-3">
                    @csrf
                    @method('PUT')
                    <div class="flex-1"><x-input name="name" label="Name" :value="$organization->name" required /></div>
                    <x-button class="mb-4">Save</x-button>
                </form>
            </x-card>
        @endcan

        <x-card title="Members">
            <ul class="divide-y divide-zinc-100">
                @foreach ($members as $member)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <div>
                            <p class="text-sm font-medium">{{ $member->name }} @if ($member->is(auth()->user()))<span class="text-zinc-500">(you)</span>@endif</p>
                            <p class="text-sm text-zinc-500">{{ $member->email }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($member->id === $organization->owner_id)
                                <span class="text-sm text-zinc-600">Owner</span>
                            @else
                                @can('members.update', $organization)
                                    <form method="POST" action="{{ route('organizations.members.update', $member) }}">
                                        @csrf
                                        @method('PUT')
                                        <select name="role" onchange="this.form.submit()" class="rounded-md border border-zinc-300 px-2 py-1 text-sm">
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->value }}" @selected($member->pivot->role === $role)>{{ $role->label() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else
                                    <span class="text-sm text-zinc-600">{{ $member->pivot->role->label() }}</span>
                                @endcan
                                @if ($member->is(auth()->user()) || auth()->user()->can('members.remove', $organization))
                                    <form method="POST" action="{{ route('organizations.members.destroy', $member) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">{{ $member->is(auth()->user()) ? 'Leave' : 'Remove' }}</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>

        @can('members.invite', $organization)
            <x-card title="Invite someone" description="They'll get an email with a link to join.">
                <form method="POST" action="{{ route('organizations.invitations.store') }}" class="flex items-end gap-3">
                    @csrf
                    <div class="flex-1"><x-input name="email" label="Email" type="email" bag="invite" required /></div>
                    <div class="mb-4">
                        <label for="role" class="mb-1 block text-sm font-medium text-zinc-700">Role</label>
                        <select id="role" name="role" class="rounded-md border border-zinc-300 px-3 py-2 text-sm">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected($role === \App\Enums\Role::Member)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-button class="mb-4">Send invite</x-button>
                </form>

                @if ($invitations->isNotEmpty())
                    <h3 class="mt-2 mb-2 text-sm font-medium">Pending invitations</h3>
                    <ul class="divide-y divide-zinc-100">
                        @foreach ($invitations as $invitation)
                            <li class="flex items-center justify-between py-2 text-sm">
                                <span>{{ $invitation->email }} · {{ $invitation->role->label() }}
                                    <span class="text-zinc-500">· {{ $invitation->isExpired() ? 'expired' : 'expires '.$invitation->expires_at->diffForHumans() }}</span>
                                </span>
                                <form method="POST" action="{{ route('organizations.invitations.destroy', $invitation) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Revoke</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @endcan
    </div>
</x-layouts.app>
