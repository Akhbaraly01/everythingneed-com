# Phase 13 — Implementation Test Evidence

Date: 2026-11-11 · Laravel 13 / PHPUnit 11.5.55 / PostgreSQL · `APP_ENV=testing`, DB `everythingneed_test`

---

## 1. New tests added in this phase

| File | Tests | What it pins down |
|---|---|---|
| `tests/Unit/Core/PricingEngineComposeTest.php` | 5 | Canonical `PricingEngine::compose()` contract: base+fee identity, coupon→fee→tax ordering, fixed-coupon cap, negative-input clamping, 2-decimal rounding. |
| `tests/Feature/Pharmacy/MedicineClassificationTest.php` | 7 | OTC/Rx/Controlled tiers, classification filter endpoint, legacy boolean bridge, boolean-only edit regression (A-3), Controlled downgrade guard, `active_ingredient` persistence, invalid tier rejection. |
| `tests/Feature/Messaging/TicketRealtimeTest.php` | 5 | Private-channel broadcast contract, no agent names in payload, internal notes never broadcast (A-1), `TicketReplied` no longer double-broadcasts (A-2), dead WebSocket does not break the reply (A-2). |

**Total new: 17 tests.** Test-file count rose from 324 → **326** files (3 new files; one existing `AdminMedicineCrudTest` was also re-verified).

---

## 2. Confirmed suite results

| Command / scope | Result |
|---|---|
| `php artisan test tests/Feature/Healthcare --stop-on-failure` | **125 passed** (501 assertions), 167.39s |
| `php artisan test tests/Unit/Core/PricingEngineComposeTest.php tests/Feature/Pharmacy tests/Feature/Messaging tests/Feature/Needs/NeedsJobsHardeningTest.php tests/Feature/Needs/ProviderAvailabilityTest.php tests/Feature/Rides/RideFareEstimateTest.php --stop-on-failure` | 77 passed / 1 failed — the single failure was the *new* dead-WebSocket test exposing defect A-2 (see §4) |
| `php artisan test tests/Feature/Messaging tests/Feature/Pharmacy/MedicineClassificationTest.php tests/Unit/Core/PricingEngineComposeTest.php` | 45 passed / 1 failed — new test `the domain reply event no longer double broadcasts` needed an explicit `created_at` (test bug, fixed) |
| `php artisan test tests/Feature/Messaging/TicketRealtimeTest.php --stop-on-failure` | **5 passed** (22 assertions), 27.80s |
| `php artisan test tests/Unit/Core/PricingEngineComposeTest.php` | **5 passed** (21 assertions) — and now **exits 0** |
| Phase C affected suites (Rides `RideFareEstimateTest`, Transportation `TransportBookingFlowTest`, all 26 `Needs` suites) | **192 passed**, 1031 assertions across the combined run |
| Previously verified (Phase 12 baseline) | Auth+Users 69/69 · Learn all · Architecture 34/34 · Transportation 38/38 · Home 20/20 |
| `php artisan test` — full run #1 (diagnostic, stopped after 26 min) | 900 passed / 1 failed → exposed A-6; log preserved at `/tmp/full_tests_partial.txt` |
| `php artisan test` — full run #2 (complete) | **2,317 passed / 4 failed / 15,150 assertions / 3,058 s / EXIT 1**. All 4 failures confined to `DeliveryLifecycleTest` (already fixed), `AuthorizationCoverageTest` (A-7) and `CustomerPageRenderTest` (A-8). No other failures across the suite |
| Targeted re-verification of all 4 affected suites | `CustomerPageRenderTest` + `AuthorizationCoverageTest` + `DeliveryLifecycleTest` + `FlightServicesTest` → **67 passed (474 assertions), EXIT 0** |
| `php artisan test` — full run #3 (**definitive**, after all fixes) | ✅ **2,322 passed / 0 failed (15,172 assertions), 325 PASS groups, EXIT 0**, 2,798.11 s. Full detail in §7 |

---

## 3. Non-test verification

| Check | Result |
|---|---|
| `php -l` on every modified PHP file (migrations, entities, controllers, services, events, seeders, routes, tests) | No syntax errors |
| `npx tsc --noEmit --pretty false` | **EXIT:0**, zero TypeScript errors |
| `npx vite build --outDir <temp>` | **EXIT:0**, 2,803 modules transformed, 373 output files, 3m 15s. Production bundle compiles after all Phase 13 TSX/TS changes. Vite emits a non-fatal advisory that the shared `vendor` chunk is 559.74 kB (169.39 kB gzip) — see performance doc recommendations. |
| `php artisan migrate` | 175 migrations applied cleanly (incl. the 2 new Phase A migrations) |
| `php artisan db:seed --force` (full chain, twice) | **EXIT:0** both runs, no errors, identical row counts — idempotent |
| `php artisan route:list --json` | 1331 routes |
| `curl` homepage / pharmacy / needs / learn / labs / api feeds | 200 across the board |
| `curl /healthcare/prescriptions` | **301** → `/healthcare/pharmaceutical-services` |
| Reverb `:8081` | running; HTTP root 404 is expected for a WebSocket endpoint |
| `php artisan config:clear` | run after `.env` broadcast change |

---

## 4. Failures encountered and what they actually were

Honest accounting — the master prompt forbids claiming false completion.

1. **Phase C combined run: 6 failed / 192 passed.** All 6 errors were
   `Undefined table: users`, `Undefined column: requires_verified_provider`,
   `Undefined table: need_provider_profiles` **in `everythingneed_test`**.
   Root cause: I launched the Healthcare suite in the background while the
   Phase C suite was still running, and both use `RefreshDatabase`, which
   executes `migrate:fresh` against the **same** `everythingneed_test`
   database. The second process dropped tables under the first one.
   After the collision the test DB has all 175 migrations and all tables.
   **This was a test-harness concurrency error, not a product defect.**
   Mitigation: all subsequent runs were executed sequentially; the 6 affected
   files were re-run cleanly.

2. **New dead-WebSocket test failed with HTTP 500.** This was a **real product
   defect (A-2)** — an unguarded `ShouldBroadcast` dispatch in
   `MessagingService::replyToTicket()`. Fixed; the test now passes.

3. **New `TicketReplied` assertion test failed** with
   `null value in column "created_at" ... violates not-null constraint`.
   A test-fixture bug (the entity requires an explicit `created_at`, which
   the real service sets). Fixed by adding `'created_at' => now()`.

4. **All-green runs returned a non-zero exit code.** Traced to `phpunit.xml`
   forcing coverage without a coverage driver (defect A-4). Removed the
   forced `<coverage><report>` block; an all-green run now returns **0**.
   This also means earlier "EXIT:1 / EXIT:2" markers in this session's logs
   were **not** test failures.

5. **First full-suite run surfaced `DeliveryLifecycleTest::rates_math`
   (defect A-6).** The assertion still expected the pre-Phase-10 flat rate
   (`14.49`) and did not account for the tier system, per-kg weight charge or
   the default `size=medium → 1.3×` multiplier. This is a **stale test**, not
   a product regression: the pricing overhaul deliberately changed those
   rates, and the endpoint was verified live. The test was rewritten to
   derive expectations from `config('rides.delivery')` and to assert tier
   ordering, weight and size factors. The first full run was stopped after
   26 minutes (900 tests passed, 1 failed) rather than allowed to finish,
   because a clean post-fix full run was required anyway; its log is
   preserved at `/tmp/full_tests_partial.txt`. The clean run is recorded
   in §7.

6. **Complete full-suite run surfaced A-7 and A-8** (4 failures total,
   2,317 passed / 15,150 assertions). Two distinct root causes:
   - **A-7 (real security hardening gap)**: `AuthorizationCoverageTest`
     flagged `POST api/flight-services/manage/lookup` as an unauthenticated
     mutating route. Guest PNR + email "Manage Booking" is intentional, but
     the route had **no rate limit**, so it was an unbounded PNR/email
     enumeration oracle. Fixed with `throttle:10,1` on the route and a
     documented `PUBLIC_ALLOWLIST` entry in the coverage test (the controller
     already requires both the PNR and exact contact email and returns a
     generic 404).
   - **A-8 (regression from Req 28)**: three `CustomerPageRenderTest`
     failures. The legacy `/healthcare/prescriptions` URL is now a 301 alias,
     but the data provider and the prescription-render regression test still
     used it and asserted 200 / a login redirect. Updated both to the
     canonical `/healthcare/pharmaceutical-services` and added a new test
     asserting the 301 for guests and authenticated users.
   All 4 affected suites were then re-run together: **67 passed (474
   assertions), EXIT 0**. A third, definitive complete run follows in §7.

---

## 5. Data-coverage verification (local DB `everythingneed`)

| Table | Before | After |
|---|---|---|
| `wallets` | 4 | **86** (one per non-deleted user) |
| `need_provider_profiles` | 0 | **12** (8 approved, trial, submitted, draft, suspended) |
| `kyc_verifications` (approved/verified) | 10 | **18** |
| `medicines` | 15 (11 OTC / 4 Rx) | **28** (17 OTC / 8 Rx / 3 Controlled) |
| `medicines.active_ingredient` populated | 0 | **24** |
| `medicines` without an image | 0 | **0** (new rows covered by `PlaceholderImageSeeder`) |
| `doctors.virtual_center_fee` populated | 0 | **6 / 6** |
| `health_tickets.flow_type` | n/a | **197** rows, all `provider_assigned` |

`products = 203`, `airports = 80`, `flights = 112`, `need_offers = 142`,
`home_page_sections = 14` (all 14 slugs active).

---

## 6. Post-implementation live HTTP sweep

Run against the live `php artisan serve` on `127.0.0.1:8000` with
`curl --noproxy '*'` (the environment proxy otherwise returns 502 for
localhost). **27 web paths + 12 API paths checked, zero unexpected statuses.**

| Area | Paths | Result |
|---|---|---|
| HOME | `/`, `/p/about-everythingneed`, `/p/terms-of-service`, `/p/faqs`, `/login` | 5 × 200 |
| NEEDS | `/needs`, `/needs/flight-services` | 2 × 200 |
| LEARN | `/learn`, `/learn/courses` | 2 × 200 |
| HEALTHCARE | `/healthcare`, `/healthcare/labs` | 2 × 200 |
| ACCOUNT | `/account` | 302 → login (auth-protected, expected) |
| Verticals | `/pharmacy`, `/flights`, `/flights/results`, `/flights/status`, `/vehicles`, `/vehicles/spare-parts`, `/hotels`, `/food`, `/agriculture`, `/properties`, `/building-services`, `/transportation` | 12 × 200 |
| Auth-protected | `/vehicles/repair`, `/healthcare/pharmaceutical-services` | 2 × 302 → login (expected) |
| Req 28 alias | `/healthcare/prescriptions` | **301** → `/healthcare/pharmaceutical-services` (guest-safe) |

Public API endpoints returning 200: `/api/medicines?per_page=15`,
`/api/medicines?classification=Controlled`, `/api/need-categories`,
`/api/doctors`, `/api/flight-services/airports`, `/api/products`,
`/api/home/feed?per_page=12`, `/api/health/labs`.

Auth-gated API endpoints correctly returning 401 for guests:
`/api/health/labs/bookings`, `/api/admin/healthcare/labs`,
`POST /api/broadcasting/auth`. These confirm the private-channel auth route
is registered and guarded (the route is `GET|POST|HEAD
api/broadcasting/auth`, registered via `withBroadcasting()` with
`['api', 'auth:sanctum']`).

**New behaviour checked against real responses (not just feature tests):**

| Check | Result |
|---|---|
| `?classification=OTC` | 17 rows, all `classification=OTC` |
| `?classification=Rx` | 8 rows, all `Rx` |
| `?classification=Controlled` | 3 rows, all `Controlled` |
| `GET /api/doctors` | 6 doctors; every payload includes `virtual_center_fee` (sample `'40.00'`) |
| `POST /api/flight-services/manage/lookup` (bogus PNR + email) | 404 with the generic `No booking matches that reference and email.` — no account existence disclosed. Route middleware now includes `ThrottleRequests:10,1` (A-7) |
| `/healthcare/prescriptions` | still 301 after the A-7 route change |

Note: `/api/healthcare/labs` is **not** a route (a guessed path in the first
sweep returned 404). The correct public lab endpoints are `/api/health/labs*`;
the admin console uses `/api/admin/healthcare/labs*` with
`permission:healthcare.labs.manage`. This is consistent with gap #13 being
disproved rather than fixed.

---

## 7. Definitive complete test-suite run

Executed after **every** fix in this phase, sequentially, with no other test
process touching `everythingneed_test`:

```bash
php artisan test > /tmp/full_tests_green.txt 2>&1
# exit code appended to the same log
```

```
Tests:    2 deprecated, 2322 passed (15172 assertions)
Duration: 2798.11s
EXIT:0
```

| Signal | Value |
|---|---|
| PASS suite groups | **325** |
| FAIL suite groups | **0** |
| Failed assertions | **0** |
| Exit code | **0** |
| PHPUnit deprecations (non-failing) | 2 |

The three suites that failed in earlier runs all pass in this run:

```
PASS  Tests\Feature\Delivery\DeliveryLifecycleTest        (rates math ✓)
PASS  Tests\Feature\Security\AuthorizationCoverageTest    (user plane mutating routes ✓)
PASS  Tests\Feature\Web\CustomerPageRenderTest            (prescriptions page renders ✓,
                                                          legacy prescriptions url
                                                          permanently redirects ✓)
```

This is the authoritative end-to-end verification record for Phase 13. The
earlier partial and failing runs are retained above (§2, §4) as an honest
audit trail rather than being removed. Raw logs:
`/tmp/full_tests_partial.txt` (run #1), `/tmp/full_tests_final.txt` (run #2),
`/tmp/full_tests_green.txt` (run #3), `/tmp/targeted_final.txt` (67-test
targeted re-verification).
