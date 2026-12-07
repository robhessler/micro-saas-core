<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
        ];
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->using(Membership::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function currentOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'current_organization_id');
    }

    public function belongsToOrganization(?Organization $organization): bool
    {
        return $organization !== null
            && $this->organizations()->whereKey($organization->id)->exists();
    }

    public function roleIn(?Organization $organization): ?Role
    {
        if ($organization === null) {
            return null;
        }

        $role = $this->organizations()->whereKey($organization->id)->first()?->pivot->role;

        return $role instanceof Role ? $role : ($role ? Role::from($role) : null);
    }

    public function hasPermission(?Organization $organization, string $permission): bool
    {
        return (bool) $this->roleIn($organization)?->allows($permission);
    }

    public function switchOrganization(Organization $organization): bool
    {
        if (! $this->belongsToOrganization($organization)) {
            return false;
        }

        $this->forceFill(['current_organization_id' => $organization->id])->save();
        $this->setRelation('currentOrganization', $organization);

        return true;
    }

    /**
     * Platform administrators can open /admin. This is separate from
     * organization roles. Grant it with: php artisan app:make-admin you@example.com
     */
    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }
}
