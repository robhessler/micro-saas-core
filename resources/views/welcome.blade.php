<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-zinc-900 antialiased">
    <header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
        <span class="font-semibold tracking-tight">{{ config('app.name') }}</span>
        <nav class="flex items-center gap-4 text-sm">
            @auth
                <a href="{{ route('dashboard') }}" class="font-medium">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="text-zinc-600 hover:text-zinc-900">Log in</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded-md bg-zinc-900 px-3 py-1.5 font-medium text-white hover:bg-zinc-700">Sign up</a>
                @endif
            @endauth
        </nav>
    </header>
    <main class="mx-auto max-w-3xl px-4 py-24 text-center">
        <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">{{ config('app.name') }}</h1>
        <p class="mt-4 text-lg text-zinc-600">Replace this page with your product's landing page.</p>
    </main>
</body>
</html>
