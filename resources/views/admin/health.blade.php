<x-layouts.admin title="Health">
    <p class="mb-4 text-sm text-zinc-600">Uptime monitors can poll <code>{{ route('health') }}</code> (200 when healthy, 503 when not). Add <code>?token=HEALTH_TOKEN</code> for details.</p>
    <x-card>
        <ul class="divide-y divide-zinc-100">
            @foreach ($checks as $name => $check)
                <li class="flex items-center justify-between py-3 text-sm">
                    <span class="font-medium capitalize">{{ $name }}</span>
                    <span @class(['text-green-700' => $check['ok'], 'text-red-600' => ! $check['ok']])>{{ $check['ok'] ? '●' : '▲' }} {{ $check['message'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-card>
</x-layouts.admin>
