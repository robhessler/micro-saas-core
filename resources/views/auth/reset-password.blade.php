<x-layouts.guest title="Choose a new password">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input name="email" label="Email" type="email" :value="$request->email" required autocomplete="username" />
        <x-input name="password" label="New password" type="password" required autofocus autocomplete="new-password" />
        <x-input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <x-button class="w-full">Reset password</x-button>
    </form>
</x-layouts.guest>
