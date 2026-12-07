<?php

namespace App\Http\Controllers\Organizations;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->user()->currentOrganization;
        Gate::authorize('audit.view', $organization);

        $logs = $organization->auditLogs()
            ->with('user')
            ->when($request->string('action')->toString(), fn ($q, $action) => $q->where('action', 'like', $action.'%'))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('organizations.audit', ['logs' => $logs, 'organization' => $organization]);
    }
}
