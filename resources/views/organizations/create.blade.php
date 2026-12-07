<x-layouts.app title="New organization">
    <x-card class="max-w-xl" description="Organizations hold your team's members, data and subscription.">
        <form method="POST" action="{{ route('organizations.store') }}">
            @csrf
            <x-input name="name" label="Organization name" required autofocus />
            <x-button>Create organization</x-button>
        </form>
    </x-card>
</x-layouts.app>
