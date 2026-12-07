<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records who did what, in which organization, to which record.
 *
 *   Audit::log('project.deleted', $project, ['name' => $project->name]);
 */
class Audit
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function log(
        string $action,
        ?Model $subject = null,
        array $properties = [],
        ?Organization $organization = null,
        ?User $user = null,
    ): AuditLog {
        $user ??= Auth::user();
        $organization ??= $subject instanceof Organization ? $subject : $user?->currentOrganization;
        $request = app()->runningInConsole() ? null : request();

        return AuditLog::create([
            'organization_id' => $organization?->id,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 512) : null,
        ]);
    }
}
