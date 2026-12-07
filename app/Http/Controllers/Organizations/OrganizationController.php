<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\CreateOrganization;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function create(): View
    {
        return view('organizations.create');
    }

    public function store(Request $request, CreateOrganization $create): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $create->handle($request->user(), $data['name']);

        return redirect()->route('organizations.settings')->with('status', 'Organization created.');
    }

    public function settings(Request $request): View
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('members.view', $organization);

        return view('organizations.settings', [
            'organization' => $organization,
            'members' => $organization->members()->orderBy('name')->get(),
            'invitations' => $organization->invitations()->latest()->get(),
            'roles' => Role::assignable(),
            'myRole' => $request->user()->roleIn($organization),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('organization.update', $organization);

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $organization->update($data);

        Audit::log('organization.updated', $organization, $data);

        return back()->with('status', 'Organization updated.');
    }

    public function switch(Request $request, Organization $organization): RedirectResponse
    {
        abort_unless($request->user()->switchOrganization($organization), 403);

        return redirect()->route('dashboard');
    }
}
