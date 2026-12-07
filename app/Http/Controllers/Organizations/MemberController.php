<?php

namespace App\Http\Controllers\Organizations;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function update(Request $request, User $member): RedirectResponse
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('members.update', $organization);

        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)->only(Role::assignable())],
        ]);

        abort_unless($member->belongsToOrganization($organization), 404);
        abort_if($member->id === $organization->owner_id, 422, 'The owner\'s role cannot be changed.');

        $organization->members()->updateExistingPivot($member->id, ['role' => $data['role']]);

        Audit::log('member.role_changed', $member, ['role' => $data['role']], $organization);

        return back()->with('status', 'Role updated.');
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        $user = $request->user();
        $organization = $user->currentOrganization;
        $leaving = $member->is($user);

        if (! $leaving) {
            Gate::authorize('members.remove', $organization);
        }

        abort_unless($member->belongsToOrganization($organization), 404);
        abort_if($member->id === $organization->owner_id, 422, 'The owner cannot be removed.');

        $organization->members()->detach($member->id);

        if ($member->current_organization_id === $organization->id) {
            $member->forceFill(['current_organization_id' => null])->save();
        }

        Audit::log($leaving ? 'member.left' : 'member.removed', $member, ['email' => $member->email], $organization);

        return $leaving
            ? redirect()->route('dashboard')->with('status', 'You left '.$organization->name.'.')
            : back()->with('status', 'Member removed.');
    }
}
