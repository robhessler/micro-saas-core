<x-layouts.guest title="Log in">
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-input name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-input name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="mb-6 flex items-center justify-between text-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" class="rounded border-zinc-300"> Remember me
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-zinc-600 underline hover:text-zinc-900">Forgot password?</a>
            @endif
        </div>
        <x-button class="w-full">Log in</x-button>
    </form>
    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-zinc-600">
            No account? <a href="{{ route('register') }}" class="font-medium text-zinc-900 underline">Sign up</a>
        </p>
    @endif
</x-layouts.guest>
