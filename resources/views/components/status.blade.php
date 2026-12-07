@php
    $messages = [
        'verification-link-sent' => 'A new verification link has been sent to your email address.',
        'profile-information-updated' => 'Profile updated.',
        'password-updated' => 'Password updated.',
        'two-factor-authentication-enabled' => 'Scan the QR code below with your authenticator app, then enter a code to confirm.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is now on.',
        'two-factor-authentication-disabled' => 'Two-factor authentication is now off.',
        'recovery-codes-generated' => 'New recovery codes generated.',
    ];
    $status = session('status');
@endphp
@if ($status)
    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800" role="status">
        {{ $messages[$status] ?? $status }}
    </div>
@endif
