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
    <header class="border-b border-zinc-200 bg-white">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="font-semibold tracking-tight">{{ config('app.name') }}</a>
                <a href="{{ route('dashboard') }}" @class(['text-sm', 'font-medium' => request()->routeIs('dashboard'), 'text-zinc-600' => ! request()->routeIs('dashboard')])>Dashboard</a>
            </div>
            <div class="flex items-center gap-4 text-sm">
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
