<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit;
use App\Support\Feature;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerPermissions();

        if (config('demo.enabled') && ! config('demo.allow_mail')) {
            config(['mail.default' => 'log']);
        }

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        Blade::if('feature', fn (string $key) => Feature::active($key));
        $this->registerAuditListeners();
    }

    /**
     * Every permission named in App\Enums\Role becomes a gate that takes an
     * organization: $user->can('members.invite', $organization).
     */
    protected function registerPermissions(): void
    {
        $permissions = collect(Role::cases())
            ->flatMap(fn (Role $role) => $role->permissions())
            ->reject(fn (string $permission) => $permission === '*')
            ->unique();

        foreach ($permissions as $permission) {
            Gate::define($permission, fn (User $user, ?Organization $organization = null) => $user->hasPermission($organization ?? $user->currentOrganization, $permission));
        }
    }

    protected function registerAuditListeners(): void
    {
        Event::listen(Login::class, fn (Login $event) => $event->user instanceof User
            ? Audit::log('auth.login', user: $event->user) : null);

        Event::listen(Logout::class, fn (Logout $event) => $event->user instanceof User
            ? Audit::log('auth.logout', user: $event->user) : null);

        Event::listen(Failed::class, fn (Failed $event) => Audit::log('auth.failed', properties: [
            'email' => $event->credentials['email'] ?? null,
        ], user: $event->user instanceof User ? $event->user : null));

        Event::listen(PasswordReset::class, fn (PasswordReset $event) => $event->user instanceof User
            ? Audit::log('auth.password_reset', user: $event->user) : null);
    }
}
