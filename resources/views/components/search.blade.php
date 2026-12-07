@props(['value' => '', 'placeholder' => 'Search'])
<form method="GET" class="mb-4 flex gap-2">
    <input name="q" value="{{ $value }}" placeholder="{{ $placeholder }}" class="w-72 rounded-md border border-zinc-300 px-3 py-1.5 text-sm">
    <x-button variant="secondary">Search</x-button>
</form>
