<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the public API:
 *  1. A browser request (it has an Origin header) that changes data must come from one of our own websites (FRONTEND_URL).
 *  2. If API_GATEWAY_KEY is set, only requests that carry that key are served, i.e. the ones sent by our Nuxt server.
 *     The Nuxt server also forwards the visitor's real address in X-Client-IP, so per-person rate limits keep working.
 */
class GatewayGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $origin = rtrim((string) $request->headers->get('Origin'), '/');
            if ($origin !== '' && ! in_array($origin, (array) config('cors.allowed_origins'), true)) {
                return $this->deny();
            }
        }

        $key = (string) config('gateway.key');
        if ($key === '' || $request->isMethod('OPTIONS') || $request->is(...(array) config('gateway.open_paths'))) {
            return $next($request);
        }

        if (! hash_equals($key, (string) $request->headers->get('X-Gateway-Key'))) {
            return $this->deny();
        }

        // the key is valid, so the forwarded visitor address can be trusted
        $ip = (string) $request->headers->get('X-Client-IP');
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            $request->server->set('REMOTE_ADDR', $ip);
        }

        return $next($request);
    }

    private function deny(): Response
    {
        return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
    }
}
