# Phase 13 — Performance Measurement (Req 45–46)

Date: 2026-11-11 · Environment: **local development** — `php artisan serve`
(PHP built-in, **single-threaded**), PostgreSQL 16 on `127.0.0.1:5432`, no
opcache/JIT tuning, no HTTP cache/CDN, `CACHE_STORE` from `.env`.

> These numbers are a **reproducible baseline for this dev environment**, not
> production capacity figures. They are deliberately reported with the
> environment attached so they cannot be mistaken for a production SLA.

---

## 1. Method

* Sequential latency: 20 samples per endpoint, `curl --noproxy '*' -w '%{time_total}'`,
  min / p50 / p95 / max / arithmetic mean computed from raw samples.
* Concurrency probe (Req 46): 80 requests, parallelism 4, mixed across four
  public surfaces; each request wrote its own result file to avoid append
  races, then the results were aggregated.
* Query-budget audit (Req 45): existing
  `tests/Feature/Performance/HomeHealthcareQueryBudgetTest.php` asserts that
  SQL count is **independent of page size** and bounded by an absolute budget
  (home feed ≤ 6 queries), catching N+1 regressions structurally.

---

## 2. Sequential latency (ms, 20 samples each)

| Endpoint | min | p50 | p95 | max | mean | HTTP |
|---|---:|---:|---:|---:|---:|---|
| `/` (Home, 14 sections) | 472.7 | 578.9 | 1121.8 | 1248.5 | 663.0 | 200 |
| `/api/home/feed?per_page=12` | 242.9 | 269.5 | 441.0 | 811.1 | 328.9 | 200 |
| `/api/medicines?per_page=15` | 223.6 | 244.4 | 385.5 | 494.0 | 274.2 | 200 |
| `/healthcare/labs` | 233.4 | 250.8 | 347.4 | 363.2 | 270.3 | 200 |
| `/pharmacy` | 233.8 | 259.1 | 413.0 | 595.4 | 293.4 | 200 |
| `/needs` | 406.6 | 500.0 | 643.1 | 710.4 | 517.4 | 200 |
| `/learn` | 261.4 | 297.7 | 396.1 | 497.8 | 321.9 | 200 |

Every request returned 200. There were no 4xx/5xx responses in the sample.

---

## 3. Concurrency probe (Req 46)

```
requests = 80, parallelism = 4
status   = {"200": 80}          ← 100% success, zero errors
p50      = 1263.0 ms
p95      = 1992.9 ms
max      = 3070.5 ms
mean     = 1294.4 ms
```

Endpoints mixed: `/api/home/feed?per_page=12`, `/api/medicines?per_page=15`,
`/healthcare/labs`, `/learn`.

Interpretation: the ~4× p50 inflation versus the sequential run is explained
almost entirely by the **single-threaded PHP built-in server serialising all 4
concurrent connections**. It is a dev-server artefact, not an application
throughput limit. No failures, no connection refusals, no database lock
contention observed. A real deployment requires PHP-FPM/Octane with multiple
workers before concurrency numbers are meaningful.

---

## 4. Structural performance controls already in the codebase

| Control | Where |
|---|---|
| Paginated list endpoints (12-item default home batch) | `HomePageController::productsPerBatch()`, `MedicineController::index()`, all module indexes |
| Infinite feed with bounded batch + "See More" | `resources/js/components/home/InfiniteProductFeed.tsx` |
| Eager loading to avoid N+1 | `Product::with('vendor:id,store_name')`, doctor/center relations |
| Query-budget regression tests | `tests/Feature/Performance/HomeHealthcareQueryBudgetTest.php` |
| `lockForUpdate()` on booking / payment paths | Needs, Rides, Healthcare, Wallet services |
| DB transactions for multi-step writes | milestone escrow, payouts, order placement |
| Rate limiting | `throttle:10,1` ticket creation, `throttle:30,1` replies, `throttle:20,1` high-frequency endpoints |
| Cache for expensive derived data | `home.products_per_batch` (300s), RBAC matrix, homepage sections |
| Broadcast failure isolation | all realtime dispatch wrapped in `try/catch` (no network wait on the request path when Reverb is down) |

---

## 5. Findings and recommendations

1. **Home (`/`) is the slowest surface** (p50 579 ms, p95 1.12 s). It renders
   14 ordered sections, each with its own `limit(6)` query. That is the main
   candidate for optimisation: cache the assembled section payload with a
   short TTL and invalidate on the relevant writes, or collapse the section
   queries into one batched query.
2. **`/needs`** (p50 500 ms) is the next candidate — category tree + rollups.
3. The API surfaces are comparatively tight (p50 244–270 ms) even on the
   built-in server.
4. Before any production SLA is stated, re-run this benchmark under
   PHP-FPM/Octane with multiple workers, opcache enabled, and a warm
   `route:cache` / `config:cache` / `view:cache`.
5. No optimisation was applied in this phase beyond the structural controls
   listed in §4; the audit asked for **measurement**, and the numbers above
   are the measured baseline.
6. **Frontend bundle (build-time measurement).** `npx vite build` transformed
   2,803 modules into 373 files in 3m 15s (EXIT 0). The shared `vendor` chunk
   is **559.74 kB / 169.39 kB gzip** and triggers Vite's >500 kB advisory.
   This is a non-fatal warning, not a build failure. Because Inertia code-splits
   each page (373 separate chunks) the vendor bundle is the only large always-
   loaded asset; splitting `react-vendor` / `inertia` further or raising
   `build.chunkSizeWarningLimit` is a future tuning decision, not a defect.

---

## 6. Reproduction

```bash
# sequential
for i in $(seq 1 20); do
  curl --noproxy '*' -s -o /dev/null -w '%{time_total}\n' \
    "http://127.0.0.1:8000/api/home/feed?per_page=12"
done

# structural N+1 budget
php artisan test tests/Feature/Performance/HomeHealthcareQueryBudgetTest.php
```
