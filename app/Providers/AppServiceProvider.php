<?php
namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Behind Cloudflare / a proxy: read the real visitor IP from the proxy headers (TRUSTED_PROXIES in .env).
        // "*" trusts only the server that connects to us (one proxy hop), so a visitor cannot fake an IP
        // by sending their own X-Forwarded-For header. Otherwise list the proxy IPs / ranges, comma separated.
        $proxies = trim((string) config('app.trusted_proxies'));
        if ($proxies === '*') {
            $proxies = (string) request()->server('REMOTE_ADDR');
        }
        $proxies = array_values(array_filter(array_map('trim', explode(',', $proxies))));
        if ($proxies) {
            TrustProxies::at($proxies);
        }

        // The one general limit for the public API: API_RATE_LIMIT requests per minute per IP (default 120).
        RateLimiter::for('api', fn(Request $request) => Limit::perMinute(max(1, (int) config('app.api_rate_limit')))->by($request->ip()));

        // Public forms. Each form has its own counters, so browsing the site never uses them up.
        // Two limits per form:
        //  - a few per 10 minutes for the same IP + same phone/email (stops repeat sends),
        //  - 30 per 10 minutes per IP (stops a bot), high enough that visitors sharing one IP
        //    (Nuxt server rendering, Cloudflare, an office network) are not blocked by each other.
        $form = fn(string $name, int $perPerson) => function (Request $request) use ($name, $perPerson) {
            $who = strtolower(trim((string) ($request->input('contact') ?: $request->input('email'))));

            return [
                Limit::perMinutes(10, $perPerson)->by($name . '|' . $request->ip() . '|' . $who),
                Limit::perMinutes(10, 30)->by($name . '|' . $request->ip()),
            ];
        };

        RateLimiter::for('contact', $form('contact', 5));
        RateLimiter::for('join', $form('join', 5));
        RateLimiter::for('donation', $form('donation', 8));
        RateLimiter::for('newsletter', $form('newsletter', 3));
    }
}
