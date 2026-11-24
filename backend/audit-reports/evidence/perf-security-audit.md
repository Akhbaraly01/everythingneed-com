# Performance & Security Audit — Second Pass (2026-11-21)

## Security (verified via curl, 2026-11-21, guest, 127.0.0.1:8000)

Pages checked: `/`, `/login`, `/api/geo/countries` (all 200).

| Header | Value | Verified |
|---|---|---|
| `X-Frame-Options` | `SAMEORIGIN` | ✅ |
| `X-Content-Type-Options` | `nosniff` | ✅ |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | ✅ |
| `Permissions-Policy` | `camera=(self "https://meet.jit.si"), geolocation=(self), microphone=(self "https://meet.jit.si")` — other sensors denied | ✅ |
| `Content-Security-Policy` | full policy (script-src/style-src/connect-src/frame-src/img-src/media-src/worker-src...) + `upgrade-insecure-requests` in `SecurityHeaders.php` | ✅ |
| `Strict-Transport-Security` | `max-age=15552000; includeSubDomains` (verified in code; header absent on HTTP only) | ✅ |
| `X-Powered-By` | `PHP/8.5.4` (present — consider removing) | note |

Sanctum stateful config + rate limiting (`throttle:login` on `/login`) verified earlier in this mission.

## Performance

### DB EXPLAIN (2026-11-21, psql 18.0.3, everythingneed)

- Products query: `SELECT ... FROM products WHERE (is_active AND approved_at IS NOT NULL) ORDER BY created_at DESC, id DESC LIMIT 48` → **9.4ms** (actual time), buffers shared hit.
- Count query: `SELECT COUNT(*) FROM products WHERE (is_active AND approved_at IS NOT NULL)` → **1.26ms**.
- Vendor eager-load: `SELECT * FROM vendors WHERE id IN (SELECT DISTINCT vendor_id FROM products)` → **0.9ms**.
- `products`: 55 rows; `vendors`: 40 rows.

### See More slowness (open)

- Endpoint `/api/home/feed?page=2&per_page=48` — DB fast, but endpoint: curl 200 in 2.7-5.7s (18.6s once); `?page=3` → 000 earlier.
- Suspects: `HomePageController::feed` chain (`Product::with('vendor:id,store_name')` + `->through()` + `->withQueryString()`), PHP process/transient, `php artisan serve` concurrency, or response serialization.
- Next: Profiler/tinker timing per stage.

## Notes

- `Product` model has casts for `rating` and `images` (line 1482/1344) — no slow accessors found.
