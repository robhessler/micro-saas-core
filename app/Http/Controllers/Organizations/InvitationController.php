<?php

namespace App\Http\Controllers\Organizations;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Notifications\OrganizationInvitation;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('members.invite', $organization);

        $data = $request->validateWithBag('invite', [
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::enum(Role::class)->only(Role::assignable())],
        ]);
        $data['email'] = strtolower($data['email']);

        if ($organization->members()->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => 'That person is already a member.'])->errorBag('invite');
        }

        $limit = $organization->planLimit('members');
        $pending = $organization->invitations()->where('email', '!=', $data['email'])->where('expires_at', '>', now())->count();

        if ($limit !== null && $organization->members()->count() + $pending >= $limit) {
            throw ValidationException::withMessages([
                'email' => "Your plan allows {$limit} ".str('member')->plural($limit).'. Upgrade to invite more people.',
            ])->errorBag('invite');
        }

        $organization->invitations()->where('email', $data['email'])->delete();

        $invitation = $organization->invitations()->create([
            'email' => $data['email'],
            'role' => $data['role'],
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays((int) config('saas.invitation_days', 7)),
        ]);

        Notification::route('mail', $invitation->email)->notify(new OrganizationInvitation($invitation));

        Audit::log('member.invited', $invitation, ['email' => $invitation->email, 'role' => $data['role']], $organization);

        return back()->with('status', 'Invitation sent to '.$invitation->email.'.');
    }

    public function destroy(Request $request, Invitation $invitation): RedirectResponse
    {
        $organization = $request->user()->currentOrganization;
        abort_unless($invitation->organization_id === $organization->id, 404);
        Gate::authorize('members.invite', $organization);

        $invitation->delete();
        Audit::log('member.invitation_revoked', null, ['email' => $invitation->email], $organization);

        return back()->with('status', 'Invitation revoked.');
    }

    public function show(string $token): View|RedirectResponse
    {
        $invitation = Invitation::with('organization')->where('token', $token)->firstOrFail();

        return view('organizations.invitation', ['invitation' => $invitation]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = Invitation::with('organization')->where('token', $token)->firstOrFail();
        $user = $request->user();

        if ($invitation->isExpired()) {
            return back()->withErrors(['invitation' => 'This invitation has expired. Ask for a new one.']);
        }

        if (strcasecmp($user->email, $invitation->email) !== 0) {
            return back()->withErrors(['invitation' => 'This invitation was sent to '.$invitation->email.'. Log in with that address to accept it.']);
        }

        $organization = $invitation->organization;
        $organization->addMember($user, $invitation->role);
        $user->switchOrganization($organization);
        $invitation->delete();

        Audit::log('member.joined', $user, ['role' => $invitation->role->value], $organization);

        return redirect()->route('dashboard')->with('status', 'Welcome to '.$organization->name.'.');
    }
}
