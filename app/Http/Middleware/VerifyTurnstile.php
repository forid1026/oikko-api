<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cloudflare Turnstile check (an invisible CAPTCHA) for the public forms.
 * Does nothing until TURNSTILE_SECRET is set.
 */
class VerifyTurnstile
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('gateway.turnstile_secret');
        if ($secret === '') {
            return $next($request);
        }

        $token = (string) $request->input('turnstile_token', '');
        $ok    = false;

        if ($token !== '' && strlen($token) <= 2048) {
            try {
                $ok = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ])->json('success') === true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if (! $ok) {
            return response()->json([
                'success' => false,
                'message' => 'Please complete the security check and try again.',
                'errors'  => ['turnstile_token' => ['The security check failed.']],
            ], 422);
        }

        return $next($request);
    }
}
