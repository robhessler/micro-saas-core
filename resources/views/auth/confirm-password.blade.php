<x-layouts.guest title="Confirm your password">
    <p class="mb-4 text-sm text-zinc-600">This is a secure area. Please confirm your password to continue.</p>
    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <x-input name="password" label="Password" type="password" required autofocus autocomplete="current-password" />
        <x-button class="w-full">Confirm</x-button>
    </form>
</x-layouts.guest>
