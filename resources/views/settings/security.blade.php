@php($user = auth()->user())
<x-layouts.app title="Settings">
    @include('settings._nav')
    <div class="grid max-w-xl gap-6">
        <x-card title="Password" description="Use a long, unique password.">
            <form method="POST" action="{{ route('user-password.update') }}">
                @csrf
                @method('PUT')
                <x-input name="current_password" label="Current password" type="password" bag="updatePassword" required autocomplete="current-password" />
                <x-input name="password" label="New password" type="password" bag="updatePassword" required autocomplete="new-password" />
                <x-input name="password_confirmation" label="Confirm new password" type="password" bag="updatePassword" required autocomplete="new-password" />
                <x-button>Update password</x-button>
            </form>
        </x-card>

        <x-card title="Two-factor authentication" description="Require a code from an authenticator app when you log in.">
            @if (! $user->two_factor_secret)
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <x-button>Turn on</x-button>
                </form>
            @else
                @if (! $user->two_factor_confirmed_at)
                    <div class="mb-4 inline-block rounded-md border border-zinc-200 bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <p class="mb-4 text-xs text-zinc-500">Setup key: <code>{{ decrypt($user->two_factor_secret) }}</code></p>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="mb-4">
                        @csrf
                        <x-input name="code" label="Code from your app" bag="confirmTwoFactorAuthentication" inputmode="numeric" autocomplete="one-time-code" required />
                        <x-button>Confirm</x-button>
                    </form>
                @else
                    <p class="mb-2 text-sm font-medium text-green-700">On</p>
                    <p class="mb-2 text-sm text-zinc-600">Store these recovery codes somewhere safe. Each one works once.</p>
                    <ul class="mb-4 grid grid-cols-2 gap-1 rounded-md bg-zinc-100 p-3 font-mono text-sm">
                        @foreach ($user->recoveryCodes() as $code)
                            <li>{{ $code }}</li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="mb-4">
                        @csrf
                        <x-button variant="secondary">New recovery codes</x-button>
                    </form>
                @endif
                <form method="POST" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger">Turn off</x-button>
                </form>
            @endif
        </x-card>
    </div>
</x-layouts.app>
