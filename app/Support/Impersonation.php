<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Lets an admin sign in as another user to see what they see. The admin's
 * id is kept in the session so they can switch back. Both directions are
 * written to the audit log.
 */
class Impersonation
{
    private const KEY = 'impersonator_id';

    public static function start(User $admin, User $target): void
    {
        Audit::log('admin.impersonation_started', $target, ['email' => $target->email], user: $admin);

        session()->put(self::KEY, $admin->id);
        Auth::guard('web')->login($target);
    }

    public static function stop(): ?User
    {
        $admin = static::impersonator();

        if (! $admin) {
            return null;
        }

        $target = Auth::user();
        session()->forget(self::KEY);
        Auth::guard('web')->login($admin);

        Audit::log('admin.impersonation_stopped', $target, ['email' => $target?->email], user: $admin);

        return $admin;
    }

    public static function active(): bool
    {
        return session()->has(self::KEY);
    }

    public static function impersonator(): ?User
    {
        $id = session(self::KEY);

        return $id ? User::find($id) : null;
    }
}
