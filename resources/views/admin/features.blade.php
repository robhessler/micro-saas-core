<x-layouts.admin title="Feature flags">
    <p class="mb-4 max-w-2xl text-sm text-zinc-600">Check a flag in code with <code>Feature::active('key')</code> or <code>@@feature('key')</code> in Blade. A flag is on for everyone when enabled, or only for the organizations listed.</p>
    <x-card class="mb-6">
        <form method="POST" action="{{ route('admin.features.store') }}" class="flex items-end gap-3">
            @csrf
            <div class="w-56"><x-input name="key" label="Key" placeholder="new-editor" required /></div>
            <div class="flex-1"><x-input name="description" label="Description" /></div>
            <x-button class="mb-4">Add flag</x-button>
        </form>
    </x-card>
    <div class="grid gap-4">
        @forelse ($flags as $flag)
            <x-card>
                <form method="POST" action="{{ route('admin.features.update', $flag) }}" class="flex flex-wrap items-end gap-4">
                    @csrf
                    @method('PUT')
                    <div class="w-56">
                        <p class="font-mono text-sm font-medium">{{ $flag->key }}</p>
                        <p class="text-sm text-zinc-500">{{ $flag->description }}</p>
                    </div>
                    <label class="mb-2 flex items-center gap-2 text-sm">
                        <input type="hidden" name="enabled" value="0">
                        <input type="checkbox" name="enabled" value="1" @checked($flag->enabled) class="rounded border-zinc-300"> On for everyone
                    </label>
                    <div class="flex-1">
                        <label class="mb-1 block text-sm font-medium text-zinc-700">Or only these organizations (slugs or ids)</label>
                        <input name="organizations" value="{{ $flag->organizations->pluck('id')->implode(', ') }}" class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm">
                    </div>
                    <x-button variant="secondary">Save</x-button>
                </form>
                <form method="POST" action="{{ route('admin.features.destroy', $flag) }}" class="mt-2" onsubmit="return confirm('Delete {{ $flag->key }}?')">
                    @csrf
                    @method('DELETE')
                    <button class="text-xs text-red-600 underline">Delete flag</button>
                </form>
            </x-card>
        @empty
            <p class="text-sm text-zinc-500">No flags yet.</p>
        @endforelse
    </div>
</x-layouts.admin>
