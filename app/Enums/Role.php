<?php

namespace App\Enums;

/**
 * Roles a user can hold inside an organization.
 *
 * Permissions are plain strings so apps can add their own without a database
 * table. Add a permission here, then check it with $user->can('permission', $organization)
 * or Gate::authorize('permission', $organization).
 */
enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => ['*'],
            self::Admin => [
                'organization.update',
                'members.view',
                'members.invite',
                'members.update',
                'members.remove',
                'audit.view',
                'billing.manage',
            ],
            self::Member => [
                'members.view',
            ],
        };
    }

    public function allows(string $permission): bool
    {
        $permissions = $this->permissions();

        return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
    }

    /**
     * Roles that can be assigned through invites or role changes.
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [self::Admin, self::Member];
    }
}
