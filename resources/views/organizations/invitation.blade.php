<x-layouts.guest title="Join {{ $invitation->organization->name }}">
    @error('invitation')
        <p class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
    @enderror

    @if ($invitation->isExpired())
        <p class="text-sm text-zinc-600">This invitation has expired. Ask the person who invited you to send a new one.</p>
    @else
        <p class="mb-6 text-sm text-zinc-600">
            You've been invited to join <strong>{{ $invitation->organization->name }}</strong> as {{ strtolower($invitation->role->label()) }}.
            The invitation was sent to {{ $invitation->email }}.
        </p>
        @auth
            <form method="POST" action="{{ route('invitations.accept', $invitation->token) }}">
                @csrf
                <x-button class="w-full">Accept invitation</x-button>
            </form>
        @else
            @php(session(['url.intended' => url()->current()]))
            <div class="grid gap-3">
                <a href="{{ route('login') }}" class="inline-flex justify-center rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700">Log in to accept</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="inline-flex justify-center rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50">Create an account</a>
                @endif
            </div>
        @endauth
    @endif
</x-layouts.guest>
