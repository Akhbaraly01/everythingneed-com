# Implementation Backlog

Status vocabulary: `DISCOVERED` → `PLANNED` → `IN_PROGRESS` → `BLOCKED` /
`IMPLEMENTED_UNVERIFIED` → `VERIFIED` / `REGRESSED` / `DEFERRED_WITH_REASON`.

Ranking: security and data integrity → broken critical workflows → privacy →
financial/booking correctness → essential gaps → admin/RBAC → UX/accessibility
→ performance → breadth → cosmetics.

## Active queue

| Task | Req | Description | Priority | Status | Evidence / next action |
|---|---|---|---|---|---|
| ENG-001 | ENG-001 | Create persistent engineering control room and reconcile prior plans | High | VERIFIED | This directory (2026-10-23) |
| HOME-A11Y-001 | HOME-004 / A11Y-001 | Mobile drawer focus trap, initial focus, focus return, Escape/scroll behavior | High | VERIFIED | Header e2e 8/8; tsc/eslint/build clean |
| HOME-001A | HOME-001 | Verify Home data/imagery work against real seeded data; ensure real rows, real links, no dead sections | High | VERIFIED | `WaveDHomeSectionsTest` 8/8; `marketplace.spec.ts` 13/13 |
| HOME-001B | HOME-002 | Audit seeded home imagery for relevance (no unrelated placeholders, no fabricated metrics) | High | VERIFIED | Seeder 6/6; 41/41 active product images exist; doctors/services complete |
| HOME-003A | HOME-003 / ADMIN-001 | Verify admin Home-sections ordering/visibility reaches the public Home | High | VERIFIED | `HomeSectionManagementTest` 9/9; admin toggle e2e passed |
| HOME-003B | SEC-001 / LEARN-001 | Prevent draft courses leaking onto public Home | High | VERIFIED | `Course::published()` + regression test 1/1 |
| HEALTH-001A | HEALTH-001/002/003/004 | Reconcile four consultation modes and their UI end-to-end | Critical | VERIFIED | Healthcare 125/501; e2e 12/12 incl. consultation-modes + schedule-publishing chains (2026-10-25) |
| HEALTH-001B | HEALTH-004 | Home-visit service-area/coverage validation (free-text address accepted for any location) | Medium | DEFERRED_WITH_REASON | Needs product decision on supported coverage areas/radius model; revisit next cycle |
| HEALTH-006A | HEALTH-006 | Availability engine, exceptions, capacity, cross-session locking | Critical | VERIFIED | `ProviderAvailabilityEngineTest` 17/60+ in isolated DB; schedule read authz +2 |
| AUTHZ-001 | SEC-001 / ADMIN-002 / RBAC-001 | Admin/user route authorization coverage gate | High | VERIFIED | `AuthorizationCoverageTest` 3/3 |
| LEARN-003B | LEARN-003 | Admin console has no editor for lesson `resources` (download links are API-only today) | Medium | VERIFIED | Resources editor in `LessonManager` (add/remove title+url rows); `AdminLessonManagementTest` 8/8 incl. round-trip; e2e lesson test extended (1 passed); Learn+Performance 97/763 (2026-10-25) |
| ADMIN-001B | ADMIN-001 / RBAC-001 | 67 of 216 catalog permissions are referenced by no route, policy, nav entry or config (legacy short tokens like `cms.manage` + granular ones like `learn.lessons.manage`) — wire them to real gates or prune them from the catalog | Medium | PARKED (needs product decision) | Product decision first; source scan reproducible from `PermissionSeeder::CATALOG` (2026-10-25 cycle 007) |
| PERF-001 | cross-cutting | Find N+1 and unbounded lists introduced by recent Home/Healthcare changes | Medium | VERIFIED (no N+1 found) | `HomeHealthcareQueryBudgetTest` 3/3: row-count-independent SQL (feed 4, doctors 2, home 27) + budgets 6/4/40 pinned; static pre-audit: rails limit/paginated, images are JSON casts, vendor/variants eager-loaded, DoctorResource column-only (2026-10-25) |
| DOC-002 | DOC-001 | Keep journals/evidence current after each cycle | High | VERIFIED (per cycle) | Update after each plan |
| E2E-011 | ENG-001 / DOC-001 | Coverage gap: customer journeys with no browser coverage at all (job apply, hotel reserve/cancel, KYC, ride booking, property inquiry) | High | VERIFIED | New `backend/e2e/uncovered-journeys.spec.ts` — 5 journeys × chromium/mobile/tablet = **15/15 passed**; each journey asserts the UI *and* the server-side result (2026-10-26) |
| KYC-002 | SEC-002 | KYC submission is accepted with **no document image** (`document_front_path`/`document_back_path` nullable) — decide whether uploads must be mandatory for review | Medium | DISCOVERED | Cycle 011 observation; `KycSubmitRequest` keeps both paths nullable, so a reviewer can face a file-less submission (2026-10-26) |
| RIDE-002 | RIDES | Drivers have no open-request feed: a booked ride only appears in the chosen driver's own list, so nobody can browse requests to pick up | Medium | DISCOVERED | Cycle 011 observation; `GET /api/drivers/rides` is driver-scoped and no public request feed exists (2026-10-26) |
| A11Y-003 | A11Y-001 | Pages that pass an `AppLayout` title *and* render their own `<h1>` expose two level-1 headings (e.g. the KYC page) | Low | DISCOVERED | Cycle 011 observation; app-wide pattern (layout title h1 + page h1) — not changed in cycle 011 (2026-10-26) |

## Recently completed (retain for audit)

| Task | Description | Status | Evidence |
|---|---|---|---|
| RIDE-001 | Ride booking silently dropped the rider's chosen vehicle: `POST /api/rides` ignored `vehicle_id`, so the ride was created with no driver and no vehicle class and no driver could see the request | VERIFIED | Chosen driver bound (`driver_id`) + server-derived `vehicle_type`; unavailable/unknown vehicle → 422 with no row; only the chosen driver may accept (409); unbound rides stay open — `RideVehicleSelectionTest` 5/5, rides+WaveN+Transport 47/249, e2e ride journey 3/3 (2026-10-26) |
| KYC-001 | KYC submit confirmation was unreachable: the success banner lived inside the form block, which unmounts when the status reloads (`submitted` → form hidden), so the applicant saw the form vanish with no confirmation | VERIFIED | Success/error banners moved next to the status card and survive the reload; e2e asserts the confirmation plus masked-only output (2026-10-26) |
| A11Y-002 | Form labels were not associated with their controls (jobs apply, property inquiry, ride booking, hotel booking) and the hotel reservation cancel button had no accessible name | VERIFIED | `htmlFor`/`id` pairs added, cancel button got `aria-label` + `title`; typecheck/lint/build clean; the new e2e drives those forms (2026-10-26) |
| PROP-001 | Property viewing-date `min` was `slice(0, 16)` — a datetime string a `date` input rejects, so past dates were silently allowed | VERIFIED | `min` now `slice(0, 10)`; e2e asserts the attribute shape and that the inquiry records the requested day (2026-10-26) |
| SCAN-001 | Full-viewport e2e sweep found the picture-search trigger hidden below 640px — phones had no entry to /scan despite the mobile-first contract | VERIFIED | `PictureSearch.tsx:146` `hidden sm:inline-flex` → `inline-flex`; `scan.spec.ts` 6/6 across chromium/mobile/tablet after fix; full sweep 233 passed / 55 skips / 0 failing (2026-10-25) |
| ADMIN-001 | Domain CRUD breadth: categories, products, services, providers, courses, centers, schedules, home, promotions, bookings, orders, moderation, refunds, config all expose real admin read+write surfaces | VERIFIED | `AdminDomainCrudCoverageTest` 2/2 (14 domains pinned to live registry; centers honestly absent; schedules provider-owned); 1164/337 route inventory (2026-10-25) |
| SEC-114 | Re-run dependency audits after dependency changes | VERIFIED (2026-10-25) | composer clean after symfony/yaml 8.1.9 (CVE-2026-109413); npm highs fixed; residue = documented Tailwind-chain (3 moderate) + dev vitest chain |
| ADMIN-001A | Sweep admin routes for stored-but-unenforced permissions and missing audit on writes: every admin route (read + write, api + web) gated; every gate token ∈ `PermissionSeeder::CATALOG`; every `can:` ability resolves to an `AdminPolicy` method delegating to catalog tokens (`viewDashboard` exempt by design); authenticated mutations audited for real bearer clients (not just `actingAs`) | VERIFIED | `AuthorizationCoverageTest` 7/7 (50 assertions, 4 new sweeps); `AuditMiddlewareTest` 6/6 (2 new real-bearer probes); 0 ungated routes of 337 admin-scope (2026-10-25) |
| SEC-003 | Object-level authz re-run on recently added surfaces: home-admin writes closed to guest/plain user; doctor availability + raw schedule object-scoped (owner-or-admin, 404 unknown); provider onboarding ignores payload-stuffed `user_id`/`id`/`status`; provider surfaces 401 for guests; directory rows carry no reviewer fields or PII | VERIFIED | New `ObjectLevelAuthzProbeTest` 5/5 (18/109 with gates+audit); existing `ProviderAvailabilityEngineTest` owner/admin replace+read probes re-confirmed (2026-10-25) |
| PAY-004 | Re-verify payment/refund/wallet idempotency after current tree changes: charge/deposit/withdraw/transfer keys, refund double-review guard, order keys, webhook signature+replay window, holds capture-twice, state-machine terminality | VERIFIED | Payments+Orders+WaveH+ApiHardening+refund-journey+state-machine **129/472**; Wallet+WalletJourney+WaveI **71/230** = 200/702 (2026-10-25) |
| LEARN-003A | Verify text/image/audio/download lesson rendering and backend validation: lesson body required on create (content/video/resources), updates cannot wipe the body, resources-only + image/audio lessons render on the learner page, honest empty state for legacy rows | VERIFIED | `AdminLessonManagementTest` 7/7; Learn+CustomerPageRender+SecurityHardening+WaveL+WaveU 168/1212; e2e `learn-non-video.spec.ts` 3/3 + playback/learning-admin 13 + admin lesson console 1; tsc/eslint/php-lint/build clean (2026-10-25) |
| NEEDS-006A | Vertical-hub dead ends: transport quote 422 (D1), building worker_id dropped (D2), booking rows unlinked (D3), doctor rail mislinks (D4), agriculture workers empty (D5), carousel wrong slug (D6) + breadth audit: deal slug/status 500 & empty `/api/deals`, jobs `company_profile` never loaded, food hardcoded cuisines, construction rail unseeded, demo jobs missing company, `seedNeedCategories` mixed-column insert crash | VERIFIED | `TransportCustomRequestTest` 5/5 + `AgricultureWorkersDirectoryTest` 3/3 + `VerticalDeadEndsTest` 6/6; suites 202/1057, 28/322, 235/1249, 40/528, 52/258; e2e `needs-dead-ends.spec.ts` 9/9 + `needs-gigs`/`marketplace`/`engagement` 54/54 (3 viewports); tsc/eslint/php-lint/build clean; dev DB backfilled + seeded (2026-10-25) |
| NEEDS-A11 | Needs edit mode can clear fields/images/attachments/invitees | VERIFIED | `NeedRequestLifecycleTest` 8/8; Needs 163/884 |
| NEEDS-ATT | Private request attachment upload/read/forgery refusal | VERIFIED | `NeedPrivateAttachmentsTest` 4/4 |
| NEEDS-DIR | Provider directory + provider saves + invite deep link | VERIFIED | `NeedProviderDirectoryTest` 6/6 |
| NEEDS-SHORT | Offer shortlisting | VERIFIED | `NeedOfferLifecycleTest` 6/6 |
| NEEDS-PG | pg_trgm indexes | VERIFIED | migration + psql inspection |

## Blocked / deferred with reason

| Task | Reason | Revisit when |
|---|---|---|
| EXT-001 Turnstile | No production keys | Keys provisioned |
| EXT-002 VAPID push | No production credentials | Credentials available |
| EXT-003 Live FX | External market-data dependency | Approved provider/licence |
| EXT-004 Reverb cutover | Deployment configuration pending | Infrastructure ready |
| Live payment capture | No production gateway credentials; mock/manual only | Credentials + compliance sign-off |
| Arbitrary provider video embedding | DRM/authentication/terms prohibit it; unsupported providers show official link | Provider offers an approved embed API |
