<x-layouts.guest title="Reset your password">
    <p class="mb-4 text-sm text-zinc-600">Enter your email and we'll send you a link to choose a new password.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus />
        <x-button class="w-full">Email reset link</x-button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="text-zinc-600 underline">Back to log in</a></p>
</x-layouts.guest>
