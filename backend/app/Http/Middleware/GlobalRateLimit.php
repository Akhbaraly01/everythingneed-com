<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route-independent global rate limiter.
 *
 * Runs in the global stack (before routing), so it covers module routes
 * registered outside the core api group. Keyed purely on client IP.
 *
 * A limit breach is answered directly with a real 429 — never by throwing an
 * exception that the generic web handler would turn into `redirect()->back()`.
 * That redirect self-loops on direct entries (no Referer) and effectively
 * takes the homepage down until the bucket decays (defect found in re-audit).
 */
class GlobalRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'global:'.$request->ip();
        $limit = max(1, (int) config('ratelimits.global_requests_per_minute', 240));
        $window = max(1, (int) config('ratelimits.global_window_seconds', 60));

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return $this->tooManyRequests($request, RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, $window);

        return $next($request);
    }

    /**
     * Build a truthful 429 response for the request's context.
     *
     * API/XHR callers get JSON (matching the other rate-limit middlewares);
     * normal browser navigations get a clean standalone error page instead of
     * a redirect, so no route can ever bounce back onto itself.
     */
    private function tooManyRequests(Request $request, int $seconds): Response
    {
        $message = 'Too many requests. Please try again in '.$seconds.' seconds.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'retry_after' => $seconds,
            ], 429)->withHeaders([
                'Retry-After' => $seconds,
                'X-RateLimit-Remaining' => 0,
            ]);
        }

        return response()->view('errors.throttled', ['seconds' => $seconds], 429)
            ->withHeaders([
                'Retry-After' => $seconds,
                'X-RateLimit-Remaining' => 0,
            ]);
    }
}
