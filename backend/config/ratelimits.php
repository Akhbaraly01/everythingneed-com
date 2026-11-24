<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Mutation rate limits (Phase 5)
    |--------------------------------------------------------------------------
    |
    | Second-layer limiter for state-changing API traffic. Reads stay on the
    | generous global/api buckets; POST/PUT/PATCH/DELETE under /api/* share
    | this tighter per-actor window on top of any route-explicit throttle.
    */
    'mutations_per_minute' => (int) env('RATELIMIT_MUTATIONS', 120),
    'mutations_window_seconds' => 60,

    /*
    |--------------------------------------------------------------------------
    | Global request limit (all routes, keyed by client IP)
    |--------------------------------------------------------------------------
    |
    | First-line defence that also covers module routes registered outside the
    | core `api` group. Breaches answer with a real 429 (JSON for API/XHR, a
    | standalone page for browser navigations), never a self-looping redirect.
    */
    'global_requests_per_minute' => (int) env('RATELIMIT_GLOBAL', 240),
    'global_window_seconds' => 60,
];
