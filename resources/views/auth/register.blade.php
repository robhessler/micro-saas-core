<x-layouts.guest title="Create your account">
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <x-input name="name" label="Name" required autofocus autocomplete="name" />
        <x-input name="email" label="Email" type="email" required autocomplete="username" />
        <x-input name="password" label="Password" type="password" required autocomplete="new-password" />
        <x-input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <x-button class="mt-2 w-full">Create account</x-button>
    </form>
    <p class="mt-6 text-center text-sm text-zinc-600">
        Already registered? <a href="{{ route('login') }}" class="font-medium text-zinc-900 underline">Log in</a>
    </p>
</x-layouts.guest>
