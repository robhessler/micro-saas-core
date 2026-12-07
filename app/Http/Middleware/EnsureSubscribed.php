<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects routes that need a paid plan: Route::middleware('subscribed').
 * Pass a plan to require a specific one: 'subscribed:business'.
 * Does nothing when billing is turned off.
 */
class EnsureSubscribed
{
    public function handle(Request $request, Closure $next, ?string $plan = null): Response
    {
        $organization = $request->user()?->currentOrganization;

        if (! $organization?->subscribed($plan)) {
            return redirect()->route('billing.show')
                ->with('status', 'That feature needs a paid plan.');
        }

        return $next($request);
    }
}
