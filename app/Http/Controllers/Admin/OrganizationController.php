<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $organizations = Organization::query()
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"))
            ->with(['owner', 'subscription'])
            ->withCount('members')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.organizations.index', ['organizations' => $organizations, 'search' => $search]);
    }

    public function show(Organization $organization): View
    {
        return view('admin.organizations.show', [
            'organization' => $organization->load(['owner', 'members', 'subscriptions']),
            'invoices' => $organization->invoices()->latest('id')->limit(24)->get(),
            'activity' => $organization->auditLogs()->with('user')->latest('id')->limit(25)->get(),
        ]);
    }
}
