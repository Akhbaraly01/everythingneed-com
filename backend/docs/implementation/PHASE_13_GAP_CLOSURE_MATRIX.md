# Phase 13 — Gap Closure Matrix (post-`START` implementation)

Companion to `docs/audit/COMPLETE_SYSTEM_AUDIT_AND_TRACEABILITY_MATRIX.md` and
`docs/audit/MASTER_AUDIT_REPORT_27_SECTIONS.md`. The read-only audit listed 14
gaps. This document records the disposition of **every** gap with the concrete
file-level evidence. Four gaps (#9, #11, #12, #13) were found on closer
inspection to be audit false-positives; they are marked **VERIFIED — NOT A
DEFECT** rather than being quietly claimed as "fixed". The disposition counts
below were recalculated from the 14 rows in §2; an earlier draft stated
11 fixed / 3 disproved, which was a counting error.

Date: 2026-11-11 · Scope: entire repository · Mode: implementation + verification

---

## 1. Summary

| Disposition | Count |
|---|---|
| FIXED (code/data written and verified) | 10 |
| VERIFIED — NOT A DEFECT (audit assumption disproved) | 4 |
| OPEN | 0 |
| **Total audit gaps** | **14** |

Priority breakdown of the original list: 4 HIGH, 5 MEDIUM, 5 LOW.
All 4 HIGH and all 5 MEDIUM are closed with evidence.

---

## 2. Gap-by-gap disposition

| # | Pri | Audit finding | Disposition | Evidence |
|---|-----|---------------|-------------|----------|
| 1 | HIGH | No `/healthcare/pharmaceutical-services` route | **FIXED** | `routes/web.php` — canonical `GET /healthcare/pharmaceutical-services` plus a 301 alias for `/healthcare/prescriptions`. The alias was moved **outside** the `auth` group so guest bookmarks still get the 301 instead of a 302 to `/login`. Verified live: `301 → /healthcare/pharmaceutical-services`. Six frontend links + page `<h1>`/`Head` title updated. |
| 2 | HIGH | No 4th consultation mode "virtual at center" | **FIXED** | Migration `2026_11_10_224327_add_virtual_at_center_and_self_service_to_healthcare.php` adds `virtual_center_fee` to `doctors` and backfills it. `virtual_at_center` added to `BookAppointment`, `BookAppointmentRequest`, `DoctorController`, `HealthcareCenterController`, `DoctorResource`, `HomePageController::presentDoctor()`. All 6 seeded doctors now have a `virtual_center_fee`. |
| 3 | MEDIUM | "Self Service" not a distinct flow | **FIXED** | Same migration adds `health_tickets.flow_type` (`provider_assigned` default / `self_service`). Written by `BookAppointment`, exposed via `AppointmentResource`, validated in `BookAppointmentRequest`. All 197 existing tickets backfilled as `provider_assigned`. |
| 4 | HIGH | No Binance-style floating chat widget | **FIXED** | New `resources/js/components/support/SupportChatWidget.tsx`: bottom-right floating launcher, expandable panel, auth guard, ticket list, ticket creation, reply composer, persisted ticket history, status badges, **no admin names**. Mounted globally in `resources/js/layouts/AppLayout.tsx`. |
| 5 | HIGH | No realtime WebSocket broadcasting | **FIXED** | New `app/Events/TicketMessageSent.php` (`ShouldBroadcast`, private `ticket.{id}` channel, `.message.sent`). New `resources/js/lib/echo.ts` (Laravel Echo v2 + `pusher-js`, `/api/broadcasting/auth`). `BROADCAST_CONNECTION=reverb`, Reverb running on `:8081`. `laravel-echo@^2.6.3` + `pusher-js@^8.6.0` installed. Best-effort dispatch guarded by `try/catch`. |
| 6 | MEDIUM | Shared pricing engine not universally consumed | **FIXED** | New canonical `PricingEngine::compose()` + `App\Services\Engines\ComposesPrices` trait. Wired into `FareEstimator` (rides), `TransportPricingService` (transport), `QuoteEstimator` (needs cost guides), `BookAppointment` (healthcare). With tax=0 and no coupon `total === base + fee`, so no existing price changed. 5 new unit tests pin the composition contract. |
| 7 | MEDIUM | `need_provider_profiles` empty (0 rows / 142 offers) | **FIXED** | New idempotent `database/seeders/DataCoverageSeeder.php`, hooked into `DatabaseSeeder` before `PlaceholderImageSeeder`. Now 12 profiles across `approved(8) / trial / submitted / draft / suspended`, 8 verified KYC rows for approved providers, all 3 real offer authors approved. |
| 8 | MEDIUM | Wallet coverage ~4.5% (4 / 89 users) | **FIXED** | Same seeder runs `Wallet::firstOrCreate()` for every active user. Verified `wallets = 86` for `86` non-deleted users (3 soft-deleted users intentionally excluded), up from 4. |
| 9 | MEDIUM | Homepage "100 products + See More" unclear | **VERIFIED — NOT A DEFECT** | `products = 203` (was 198 at audit time). `HomePageController::productsPerBatch()` reads `home.products_per_batch = 12` and paginates. `resources/js/components/home/InfiniteProductFeed.tsx` renders `loadMoreLabel = 'See More Products & Services'` and is mounted in `resources/js/pages/Home/Index.tsx`. No code change required; requirement was already met. |
| 10 | LOW | Medicine classification boolean-only | **FIXED** | Migration `2026_11_10_224337_add_classification_to_medicines.php` adds `classification` (OTC/Rx/Controlled) + `active_ingredient`, backfills `Rx` from `requires_prescription`. `Medicine` model derives the boolean from the tier. `MedicineController` gained classification filtering, validation, and `normalizeClassification()` (legacy boolean bridge + Controlled downgrade guard). Storefront filter chips + badges (`pharmacy/Index.tsx`, `pharmacy/Show.tsx`), admin CRUD select + column (`admin/Pharmacy.tsx`). Catalogue now 28 items: 17 OTC / 8 Rx / 3 Controlled; 24 have an active ingredient; 0 lack images. |
| 11 | LOW | `courses` lacks `is_published` | **VERIFIED — NOT A DEFECT** | `courses` uses `status` + `published_at` + `deleted_at`, which is the same publish state expressed as a lifecycle enum. `LearnDemoSeeder` and the Learn controllers consistently use `status`. Adding a redundant boolean would create a second source of truth. |
| 12 | LOW | `home_page_sections` uses `slug`, docs say `section_key` | **VERIFIED — NOT A DEFECT** | Repository-wide search finds **zero** `section_key` references in PHP, TSX, migrations or docs. `slug` is the real, consistently used column (`HomePageSectionsSeeder`, `HomePageController`). The audit note was an assumption, not a code defect. |
| 13 | LOW | No dedicated admin page for Lab management | **VERIFIED — NOT A DEFECT** | Lab management exists as two full tabs (`labs`, `lab-bookings`) inside `resources/js/pages/admin/Healthcare.tsx`, backed by `/api/admin/healthcare/labs*` with `permission:healthcare.labs.manage`. The audit looked for a *standalone* page; the feature is implemented as tabs of the Healthcare console. |
| 14 | LOW | Prescription page has no title heading | **FIXED** | `resources/js/pages/healthcare/Prescriptions.tsx` — `AppLayout title`, `Head title`, and a visible `<h1>Pharmaceutical Services</h1>`. |

---

## 3. Additional defects found and fixed during implementation

These were **not** in the original 14-gap list; they surfaced while writing
verification tests. They are recorded so the "all green" result is honest.

| # | Defect | Root cause | Fix |
|---|--------|-----------|-----|
| A-1 | Internal staff notes were pushed to the customer's private WebSocket channel | `TicketController::reply()` broadcast every message, including `is_internal` | Broadcast skipped for internal notes; widget also drops any `is_internal` frame (defence in depth). Regression test added. |
| A-2 | A dead WebSocket server turned a successful ticket reply into HTTP 500 | `Modules\Messaging\Events\TicketReplied` implemented `ShouldBroadcast` and was dispatched **unguarded** from `MessagingService::replyToTicket()` | Converted `TicketReplied` to a pure domain event (its only consumer is `NotifyUserOfReply`); realtime is now owned solely by the guarded `TicketMessageSent`. This also removed a duplicate push — two events were firing on `private-ticket.{id}` per reply. `MessagingService` dispatch is now best-effort too. |
| A-3 | Boolean-only medicine edits silently lost the prescription flag | `Medicine::saving` re-derived `requires_prescription` from the unchanged `OTC` classification | `MedicineController::normalizeClassification()` derives a coherent tier from the legacy boolean; Controlled substances cannot be downgraded. Regression test added. |
| A-4 | **Every** all-green `php artisan test` run exited 1 | `phpunit.xml` forced a `<coverage><report>` block; with no Xdebug/PCOV, PHPUnit 11 raised "No code coverage driver available" as a runner warning → `OK, but there were issues!` → exit 1 | Coverage removed from the default config (still opt-in via CLI flags). Verified: all-green run now exits **0**. |
| A-5 | Legacy `/healthcare/prescriptions` returned 302 for guests | Redirect route was inside `Route::middleware('auth')->group()` | Moved the 301 alias outside the group. Verified live. |
| A-6 | Full-suite `DeliveryLifecycleTest::rates_math` failed | Stale assertion from before the Phase 10 pricing overhaul: hardcoded `6.99 + 10 × 0.75 = 14.49` and ignored the 4 tiers, per-kg weight charge and `size=medium → 1.3×` factor | Rewrote the test to derive expectations from `config('rides.delivery')` and to assert tier ordering, weight and size factors. **Production pricing code unchanged** — the test was wrong, not the product. |
| A-7 | `AuthorizationCoverageTest` flagged `POST api/flight-services/manage/lookup` as an unauthenticated mutating route; the endpoint was also **unthrottled**, making it a PNR/email enumeration oracle | Guest "Manage Booking" (PNR + contact email) is intentional by product design, but had no rate limit and no explicit allowlist entry | Added `throttle:10,1` to the route in `Modules/Rides/Routes/api.php` and an explicit, documented `PUBLIC_ALLOWLIST` entry in `AuthorizationCoverageTest`. The controller already requires both PNR and exact contact email and returns a generic 404 on mismatch. Security hardening, not a feature removal. |
| A-8 | Three `CustomerPageRenderTest` failures (301 instead of 200, and a guest redirect to the canonical URL instead of `/login`) | The Req 28 rename changed `/healthcare/prescriptions` into a permanent 301 alias, but the page-render sweep still used the legacy URL in its data provider and in a dedicated regression test | Updated the data provider and the regression test to the canonical `/healthcare/pharmaceutical-services`, and added a new test asserting the legacy URL returns a guest-safe **301** for both guests and authenticated users. This closes the regression and pins Req 28 behaviour. |

---

## 4. Verification commands

```bash
php artisan migrate                      # 175 migrations, clean
php artisan db:seed --force              # EXIT:0, no errors, fully idempotent
php artisan db:seed --force              # second run: identical row counts
php artisan route:list --json            # 1331 routes
php -l <every modified PHP file>         # no syntax errors
npx tsc --noEmit --pretty false          # EXIT:0, zero TypeScript errors
npx tsc --noEmit --pretty false          # EXIT:0
npx vite build --outDir <temp>           # EXIT:0, 2803 modules, 373 files
php artisan test                         # DEFINITIVE: 2322 passed / 0 failed
                                         # (15172 assertions), 325 PASS groups,
                                         # EXIT:0 — see PHASE_13_TEST_EVIDENCE.md §7
curl --noproxy '*' -i localhost:8000/healthcare/prescriptions   # 301
```

Live servers at verification time:
`http://127.0.0.1:8000/` → 200 · Reverb WebSocket on `:8081` → 404 at HTTP root (expected for a WS endpoint).
Live HTTP sweep: 27 web paths + 12 API paths, no unexpected status codes.
