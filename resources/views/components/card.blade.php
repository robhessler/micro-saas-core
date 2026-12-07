@props(['title' => null, 'description' => null])
<section {{ $attributes->merge(['class' => 'rounded-xl border border-zinc-200 bg-white p-6 shadow-sm']) }}>
    @if ($title)
        <h2 class="text-base font-semibold">{{ $title }}</h2>
    @endif
    @if ($description)
        <p class="mt-1 mb-4 text-sm text-zinc-600">{{ $description }}</p>
    @endif
    {{ $slot }}
</section>
