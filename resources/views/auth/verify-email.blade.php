<x-layouts.guest title="Verify your email">
    <p class="mb-4 text-sm text-zinc-600">Thanks for signing up. Please click the link we just emailed you. If it didn't arrive, we can send another.</p>
    <div class="flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button>Resend email</x-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-zinc-600 underline">Log out</button>
        </form>
    </div>
</x-layouts.guest>
