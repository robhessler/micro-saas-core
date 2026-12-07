<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $users = User::query()
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->withCount('organizations')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'search' => $search]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load('organizations'),
            'activity' => $user->hasMany(AuditLog::class)->latest('id')->limit(25)->get(),
        ]);
    }

    public function impersonate(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'You are already signed in as this user.');
        abort_if($user->isAdmin(), 403, 'Admins cannot be impersonated.');

        Impersonation::start($request->user(), $user);

        return redirect()->route('dashboard');
    }

    public function stopImpersonating(): RedirectResponse
    {
        $admin = Impersonation::stop();
        abort_unless($admin, 403);

        return redirect()->route('admin.users.index');
    }

    public function toggleAdmin(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot change your own admin access.');

        $user->forceFill(['is_admin' => ! $user->is_admin])->save();
        Audit::log($user->is_admin ? 'admin.granted' : 'admin.revoked', $user, ['email' => $user->email]);

        return back()->with('status', $user->is_admin ? 'Admin access granted.' : 'Admin access removed.');
    }
}
