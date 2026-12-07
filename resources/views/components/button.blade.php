@props(['variant' => 'primary'])
@php
    $classes = match ($variant) {
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'secondary' => 'border border-zinc-300 bg-white text-zinc-900 hover:bg-zinc-50',
        default => 'bg-zinc-900 text-white hover:bg-zinc-700',
    };
@endphp
<button {{ $attributes->merge(['type' => 'submit', 'class' => "inline-flex items-center justify-center rounded-md px-4 py-2 text-sm font-medium transition $classes"]) }}>
    {{ $slot }}
</button>
