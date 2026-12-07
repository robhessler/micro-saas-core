<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes sure the signed-in user has a valid current organization, and shares
 * it with every view as $currentOrganization.
 */
class EnsureCurrentOrganization
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $current = $user->currentOrganization;

            if (! $current || ! $user->belongsToOrganization($current)) {
                $first = $user->organizations()->orderBy('organizations.id')->first();

                if (! $first) {
                    return $request->routeIs('organizations.create', 'organizations.store', 'invitations.*')
                        ? $next($request)
                        : redirect()->route('organizations.create');
                }

                $user->switchOrganization($first);
            }

            View::share('currentOrganization', $user->currentOrganization);
        }

        return $next($request);
    }
}
