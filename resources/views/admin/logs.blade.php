<x-layouts.admin title="Logs">
    <p class="mb-4 text-sm text-zinc-600">Last 400 lines of <code>{{ $file }}</code>, newest at the bottom.</p>
    <pre class="max-h-[75vh] overflow-auto rounded-xl bg-zinc-900 p-4 text-xs leading-relaxed text-zinc-100">{{ $lines ? implode("\n", $lines) : '(log is empty)' }}</pre>
</x-layouts.admin>
