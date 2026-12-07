<?php

namespace App\Http\Controllers;

use App\Support\Health;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /health for uptime monitors. Returns 200 or 503. Per-check details are
 * included only when ?token= matches HEALTH_TOKEN.
 */
class HealthController extends Controller
{
    public function __invoke(Request $request, Health $health): JsonResponse
    {
        $checks = $health->run();
        $ok = collect($checks)->every(fn ($check) => $check['ok']);
        $token = config('app.health_token');

        $body = ['status' => $ok ? 'ok' : 'failing'];

        if ($token && hash_equals($token, (string) $request->query('token'))) {
            $body['checks'] = $checks;
        }

        return response()->json($body, $ok ? 200 : 503);
    }
}
