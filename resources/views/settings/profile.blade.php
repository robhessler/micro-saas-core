<x-layouts.app title="Settings">
    @include('settings._nav')
    <div class="grid max-w-xl gap-6">
        <x-card title="Profile" description="Your name and email address.">
            <form method="POST" action="{{ route('user-profile-information.update') }}">
                @csrf
                @method('PUT')
                <x-input name="name" label="Name" :value="auth()->user()->name" bag="updateProfileInformation" required />
                <x-input name="email" label="Email" type="email" :value="auth()->user()->email" bag="updateProfileInformation" required />
                <x-button>Save</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.app>
