<nav class="mb-6 flex gap-4 border-b border-zinc-200 text-sm">
    @php
        $tabs = ['organizations.settings' => 'Members'];
        if (auth()->user()->can('audit.view', $currentOrganization)) {
            $tabs['organizations.audit'] = 'Audit log';
        }
    @endphp
    @foreach ($tabs as $route => $label)
        <a href="{{ route($route) }}" @class([
            '-mb-px border-b-2 pb-2',
            'border-zinc-900 font-medium' => request()->routeIs($route),
            'border-transparent text-zinc-600 hover:text-zinc-900' => ! request()->routeIs($route),
        ])>{{ $label }}</a>
    @endforeach
</nav>
