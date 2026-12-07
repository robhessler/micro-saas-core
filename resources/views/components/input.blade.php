@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default'])
<div class="mb-4">
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-zinc-700">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->merge(['class' => 'block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm shadow-xs focus:border-zinc-900 focus:outline-none focus:ring-1 focus:ring-zinc-900']) }}>
    @error($name, $bag)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
