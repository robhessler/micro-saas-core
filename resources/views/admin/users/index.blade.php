<x-layouts.admin title="Users">
    <x-search :value="$search" placeholder="Name or email" />
    <x-card>
        <table class="w-full text-left text-sm">
            <thead class="text-zinc-500"><tr><th class="py-2">Name</th><th>Email</th><th>Orgs</th><th>Joined</th><th></th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach ($users as $user)
                    <tr>
                        <td class="py-2"><a href="{{ route('admin.users.show', $user) }}" class="font-medium underline">{{ $user->name }}</a> @if ($user->is_admin)<span class="ml-1 rounded bg-zinc-900 px-1.5 py-0.5 text-xs text-white">admin</span>@endif</td>
                        <td>{{ $user->email }} @unless ($user->email_verified_at)<span class="text-xs text-amber-600">unverified</span>@endunless</td>
                        <td>{{ $user->organizations_count }}</td>
                        <td class="text-zinc-500">{{ $user->created_at->toFormattedDateString() }}</td>
                        <td class="text-right">
                            @unless ($user->is_admin || $user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.impersonate', $user) }}">@csrf <button class="text-sm underline">Sign in as</button></form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $users->links() }}</div>
    </x-card>
</x-layouts.admin>
