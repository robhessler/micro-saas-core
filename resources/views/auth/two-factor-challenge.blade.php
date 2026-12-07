<x-layouts.guest title="Two-factor authentication">
    <div x-data="{ recovery: false }">
        <p class="mb-4 text-sm text-zinc-600" x-show="! recovery">Enter the 6-digit code from your authenticator app.</p>
        <p class="mb-4 text-sm text-zinc-600" x-show="recovery" x-cloak>Enter one of your emergency recovery codes.</p>
        <form method="POST" action="{{ route('two-factor.login.store') }}">
            @csrf
            <div x-show="! recovery">
                <x-input name="code" label="Code" inputmode="numeric" autocomplete="one-time-code" autofocus />
            </div>
            <div x-show="recovery" x-cloak>
                <x-input name="recovery_code" label="Recovery code" autocomplete="one-time-code" />
            </div>
            <x-button class="w-full">Log in</x-button>
        </form>
        <button type="button" class="mt-4 w-full text-center text-sm text-zinc-600 underline" @click="recovery = ! recovery"
            x-text="recovery ? 'Use an authentication code' : 'Use a recovery code'">Use a recovery code</button>
    </div>
</x-layouts.guest>
