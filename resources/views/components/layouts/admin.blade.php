@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-zinc-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ? $title.' · ' : '' }}Admin · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-zinc-900 antialiased">
    @include('partials.demo-banner')
    <div class="flex min-h-full">
        <aside class="w-56 shrink-0 bg-zinc-900 px-3 py-4 text-sm text-zinc-300">
            <a href="{{ route('admin.dashboard') }}" class="mb-6 block px-3 font-semibold text-white">{{ config('app.name') }} admin</a>
            @php
                $links = [
                    'admin.dashboard' => 'Overview',
                    'admin.users.*' => 'Users',
                    'admin.organizations.*' => 'Organizations',
                    'admin.invoices.*' => 'Invoices',
                    'admin.features.*' => 'Feature flags',
                    'admin.jobs' => 'Jobs',
                    'admin.audit' => 'Audit log',
                    'admin.logs' => 'Logs',
                    'admin.health' => 'Health',
                ];
            @endphp
            <nav class="space-y-0.5">
                @foreach ($links as $pattern => $label)
                    @continue($pattern === 'admin.invoices.*' && ! config('billing.enabled'))
                    @php($route = str_ends_with($pattern, '.*') ? str_replace('.*', '.index', $pattern) : $pattern)
                    <a href="{{ route($route) }}" @class(['block rounded px-3 py-1.5', 'bg-zinc-800 text-white' => request()->routeIs($pattern), 'hover:bg-zinc-800 hover:text-white' => ! request()->routeIs($pattern)])>{{ $label }}</a>
                @endforeach
            </nav>
            <a href="{{ route('dashboard') }}" class="mt-8 block px-3 text-zinc-400 hover:text-white">← Back to app</a>
        </aside>
        <main class="min-w-0 flex-1 px-8 py-6">
            @if ($title)
                <h1 class="mb-6 text-2xl font-semibold tracking-tight">{{ $title }}</h1>
            @endif
            <x-status />
            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
