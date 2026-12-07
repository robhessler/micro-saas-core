<x-layouts.guest title="Log in">
    @if (config('demo.enabled'))
        <div class="mb-6">
            <p class="mb-2 text-sm font-medium">Try the demo as…</p>
            <div class="grid gap-2">
                @foreach (config('demo.personas') as $key => $persona)
                    <form method="POST" action="{{ route('demo.login', $key) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-md border border-zinc-300 px-3 py-2 text-left text-sm hover:border-zinc-900">
                            <span class="font-medium">{{ $persona['name'] }}</span>
                            <span class="block text-xs text-zinc-500">{{ $persona['blurb'] ?? ucfirst($persona['role']) }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
            <p class="mt-4 text-center text-xs text-zinc-500">or log in with an account</p>
        </div>
    @endif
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
