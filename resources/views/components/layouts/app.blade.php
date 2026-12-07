@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-zinc-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full font-sans text-zinc-900 antialiased">
    @include('partials.demo-banner')
    @if (\App\Support\Impersonation::active())
        <div class="flex items-center justify-center gap-3 bg-amber-100 px-4 py-2 text-sm text-amber-900">
            You're signed in as {{ auth()->user()->email }}.
            <form method="POST" action="{{ route('impersonation.stop') }}">@csrf <button type="submit" class="font-medium underline">Return to your account</button></form>
        </div>
    @endif
    <header class="border-b border-zinc-200 bg-white">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="font-semibold tracking-tight">{{ config('app.name') }}</a>
                @isset($currentOrganization)
                    <details class="relative">
                        <summary class="cursor-pointer list-none rounded-md border border-zinc-200 px-2 py-1 text-sm">
                            {{ $currentOrganization->name }} <span class="text-zinc-400">▾</span>
                        </summary>
                        <div class="absolute left-0 z-10 mt-1 w-64 rounded-md border border-zinc-200 bg-white p-1 text-sm shadow-lg">
                            @foreach (auth()->user()->organizations()->orderBy('name')->get() as $organization)
                                <form method="POST" action="{{ route('organizations.switch', $organization) }}">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" @class(['block w-full rounded px-3 py-1.5 text-left hover:bg-zinc-100', 'font-medium' => $organization->is($currentOrganization)])>{{ $organization->name }}</button>
                                </form>
                            @endforeach
                            <div class="my-1 border-t border-zinc-100"></div>
                            <a href="{{ route('organizations.settings') }}" class="block rounded px-3 py-1.5 hover:bg-zinc-100">Organization settings</a>
                            <a href="{{ route('organizations.create') }}" class="block rounded px-3 py-1.5 hover:bg-zinc-100">New organization</a>
                        </div>
                    </details>
                @endisset
                <a href="{{ route('dashboard') }}" @class(['text-sm', 'font-medium' => request()->routeIs('dashboard'), 'text-zinc-600' => ! request()->routeIs('dashboard')])>Dashboard</a>
                <a href="{{ route('organizations.settings') }}" @class(['text-sm', 'font-medium' => request()->routeIs('organizations.*'), 'text-zinc-600' => ! request()->routeIs('organizations.*')])>Team</a>
                @if (Route::has('billing.show') && isset($currentOrganization) && auth()->user()->can('billing.manage', $currentOrganization))
                    <a href="{{ route('billing.show') }}" @class(['text-sm', 'font-medium' => request()->routeIs('billing.*'), 'text-zinc-600' => ! request()->routeIs('billing.*')])>Billing</a>
                @endif
            </div>
            <div class="flex items-center gap-4 text-sm">
                @can('admin')
                    <a href="{{ route('admin.dashboard') }}" class="text-zinc-600 hover:text-zinc-900">Admin</a>
                @endcan
                <a href="{{ route('settings.profile') }}" class="text-zinc-600 hover:text-zinc-900">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-zinc-600 hover:text-zinc-900">Log out</button>
                </form>
            </div>
        </nav>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8">
        @if ($title)
            <h1 class="mb-6 text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        @endif
        <x-status />
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
