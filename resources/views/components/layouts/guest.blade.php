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
    <main class="flex min-h-full flex-col items-center justify-center px-4 py-12">
        <a href="{{ url('/') }}" class="mb-8 text-xl font-semibold tracking-tight">{{ config('app.name') }}</a>
        <div class="w-full max-w-sm rounded-xl border border-zinc-200 bg-white p-8 shadow-sm">
            @if ($title)
                <h1 class="mb-6 text-lg font-semibold">{{ $title }}</h1>
            @endif
            <x-status />
            {{ $slot }}
        </div>
    </main>
    @livewireScripts
</body>
</html>
