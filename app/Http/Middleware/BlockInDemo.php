<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In demo mode, stops visitors changing passwords, emails or 2FA on the
 * shared demo accounts. The list lives in config/demo.php.
 */
class BlockInDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('demo.enabled') && $request->route()?->named(...config('demo.blocked_routes', []))) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Disabled in the demo.'], 403)
                : back()->with('status', 'That action is disabled in the demo.');
        }

        return $next($request);
    }
}
