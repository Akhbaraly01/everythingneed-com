# Feature Catalog — Engineering View

The exhaustive route-derived inventory remains:
`docs/product/EVERYTHINGNEED_FEATURE_CATALOG.md` (1902 features, generated
2026-10-15). It records route existence, not acceptance. This page tracks what
has been independently verified or is known to need work.

Statuses: `VERIFIED` (automated test/runtime evidence), `PARTIALLY_VERIFIED`
(some paths tested), `IMPLEMENTED_UNVERIFIED`, `DISCOVERED`.

## Platform and shared chrome

| Capability | Status | Evidence |
|---|---|---|
| Guest/auth/role middleware | VERIFIED | `AuthorizationCoverageTest` 3/3; existing auth suites |
| Mobile/desktop header, drawer, role sidebars | VERIFIED | `marketplace-header.spec.ts` 8/8 (chromium, 2026-10-23) |
| Drawer keyboard focus management | VERIFIED | same suite, new focus-trap test |
| Global search entry, locale/currency switcher | PARTIALLY_VERIFIED | header e2e opens pages; dedicated specs exist |
| Theme toggle | PARTIALLY_VERIFIED | component-level/visual only |
| Single `<h1>` per page (no duplicate `AppLayout` title + page `<h1>`) | VERIFIED | `A11Y-003` fixed: 151 pages de-duplicated; 22 unused icon imports removed; typecheck/lint/build clean; e2e account+header 8/8 (cycle 015, 2026-10-26) |

## Needs

Full 163-test module evidence in `docs/testing/NEEDS_VERIFICATION_REPORT.md`.

| Capability | Status |
|---|---|
| Request lifecycle, edit/clear, duplicate, visibility | VERIFIED |
| Offers, accept/award, milestones, escrow, release | VERIFIED |
| Private attachments and signed reads | VERIFIED |
| Provider directory, saves, invite-only jobs, shortlist | VERIFIED |
| Saved searches, provider profile, matching | VERIFIED |
| Human-needs vertical breadth (building, agriculture, household, professional, jobs, transport, food, property) | VERIFIED | NEEDS-006A cycle 005: `VerticalDeadEndsTest` 6/6, `AgricultureWorkersDirectoryTest` 3/3, `TransportCustomRequestTest` 5/5, e2e `needs-dead-ends.spec.ts` 9/9 |

## Healthcare

| Capability | Status | Evidence |
|---|---|---|
| Availability rules/exceptions/timezone/capacity | VERIFIED | `ProviderAvailabilityEngineTest` 15/60 |
| Concurrency and slot guards | VERIFIED | cross-session + DB exclusion tests |
| Booking, payment, refund, consultation, messages, video room | VERIFIED | full suite 118/477 |
| Labs, prescriptions, records, aid | VERIFIED | module suites |
| Four consultation modes (`in_person`, `virtual`, self-service home, home visit) backend | VERIFIED | `HealthcareBookingsTest`, `ConsultationWorkflowTest`, queue tests |
| Same modes in browser UI | VERIFIED | cycle 004: `e2e/healthcare.spec.ts` consultation-modes + schedule-publishing 12 passed |

## Learn

| Capability | Status | Evidence |
|---|---|---|
| Catalog, enrollment, lesson progress, quizzes, certificates | VERIFIED | prior Learn suites; cycle 013: `e2e/account-journeys.spec.ts` 9/9 × 3 projects covers enroll → lesson → complete → certificate |
| Video playback allowlist/embed/native/fallback | VERIFIED | `video.test.ts`, `LearnFeedV2Test`, `playback.spec.ts` |
| Text/image/audio/download non-video lessons | VERIFIED | body required on create/update (CourseController); render states verified e2e 3/3 + feature 7/7 (cycle 006) |
| Moderation/review/admin controls | VERIFIED | `LearnModerationV2Test`, permission tests |

## Home

| Capability | Status |
|---|---|
| Admin-managed sections and destinations | VERIFIED | `HomeSectionManagementTest` 9/9 (cycle 007 full-tree batch 1) |
| Seeded real imagery / no unrelated placeholder | VERIFIED | cycles 002–003 + `SeedPlaceholderImageSeederVerticalsTest` 3/3, `ProductImageSeederTest` 2/2, `NoDeadImageHostsTest` |
| Empty/error states and mobile layout | PARTIALLY_VERIFIED |

## Commerce, payments, wallet

| Capability | Status |
|---|---|
| Server-side totals, stock, checkout, orders | VERIFIED (existing suites) |
| Payment webhook idempotency, refunds, ledger, payouts | VERIFIED (mock/manual) |
| Live gateway capture | BLOCKED (no credentials) |
| Subscriptions, wallet, disputes | VERIFIED (existing suites) |
| Cart drawer, cart page and checkout UI (tax line, honest success, guest prompt) | VERIFIED (cycle 012 e2e 3/3 + `PaymentRetryAfterFailureTest` 4/4) |
| Payment retry after a failed attempt (same row, no second debit, amount pinned) | VERIFIED (cycle 012 `PaymentRetryAfterFailureTest`) |

## Vertical services (cycle 011 + cycle 012 coverage audits)

| Capability | Status | Evidence |
|---|---|---|
| Job application from the posting page to "My applications" | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 (chromium/mobile/tablet) + `JobApplicationJourneyTest` |
| One-click apply from the job detail page (JSON API fix) | VERIFIED | `e2e/uncovered-journeys.spec.ts` new probe 3/3 × 3 projects; `api.post` + toast instead of Inertia `router.post` |
| Hotel reserve → pending → cancel with reference | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + Hotels domain suite |
| Identity verification: masked number only, visible confirmation | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + `WaveIWalletKycTest` |
| Ride fare estimate, booking, bound vehicle and the driver open-request feed | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + `RideVehicleSelectionTest` 5/5 + `DriverOpenRequestsTest` 8/8 (cycle 016) |
| Property viewing inquiry with a valid viewing date | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + `ViewingTourSlotsTest` |
| Form labels bound to their controls (jobs, hotels, KYC, rides, property) | VERIFIED | cycle 011 `htmlFor`/`id`/`aria-label` pass; typecheck/lint/build clean |
| Marketplace cart drawer → cart → checkout → paid order → track order | VERIFIED | `e2e/commerce-journeys.spec.ts` 3/3 (chromium/mobile/tablet) + `PaymentRetryAfterFailureTest` 4/4 |
| Flight search → operating-day booking → ticket → my bookings → cancel | VERIFIED | `e2e/commerce-journeys.spec.ts` 3/3 + `FlightBookingTest` (incl. the non-operating-day refusal) |
| Food browse → menu → cart with per-item notes → checkout → tracker → history → cancel | VERIFIED | `e2e/commerce-journeys.spec.ts` 3/3 + `FoodOrderJourneyTest` 7/7 |
| Checkout honesty: tax line shown, success only on a confirmed `succeeded` payment, failed charge reported as failed | VERIFIED | cycle 012 checkout journey + `PaymentRetryAfterFailureTest` |
| Form labels bound to their controls (checkout, flight search/booking, food checkout/cart) and named buttons (flight pagination, food cart steppers) | VERIFIED | cycle 012 `htmlFor`/`id`/`aria-label` pass; typecheck/lint/build clean |
| Food order contact data (delivery phone, order notes) persisted and visible to the restaurant | VERIFIED | cycle 012 migration `2026_10_26_000001` + `FoodOrderJourneyTest` + admin food console |
| Food settlement model (no online payment, no delivery fee) and device-local food cart | DISCOVERED | `FOOD-008`, `FOOD-009` — product decisions |
| Remaining customer journeys (wallet top-up, healthcare appointment, learning enrollment, needs request→offer) | VERIFIED | Covered by `e2e/account-journeys.spec.ts` 9/9 × 3 projects (cycle 013); healthcare booking is covered by `healthcare.spec.ts`. Remaining product decisions/known items: FOOD-008/009/010, FLIGHT-004, PAY-006, KYC-002. |

## Admin and RBAC

| Capability | Status |
|---|---|
| Route-level permission gates on admin mutations | VERIFIED (3/3 sweep) |
| Granular permission catalog and role grants | VERIFIED (RBAC suites) |
| Domain admin CRUD breadth | VERIFIED | `AdminDomainCrudCoverageTest` 2/2 (2026-10-25) |
| Audit logging of sensitive mutations | VERIFIED for audited surfaces |
| Permission token enforcement (ADMIN-001B) | VERIFIED | All 216 catalog tokens cross-referenced against routes/policies/controllers: 132 wired to route gates; 84 reserved (27 legacy short-form mapped by migration; 57 granular for future admin routes). All 84 role-definable and RBAC-tested; none gate an unprotected route. `AuthorizationCoverageTest` 9/9, `AuditMiddlewareTest` 6/6, all RBAC tests 115/2981 (cycle 014, 2026-10-26) |

## Not feature work

External blockers (Turnstile, VAPID push, live FX, production Reverb) and
their disclosure live in `MASTER_REQUIREMENTS.md` and `SECURITY_REGISTER.md`.
