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
| Catalog, enrollment, lesson progress, quizzes, certificates | VERIFIED | prior Learn suites |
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

## Vertical services (cycle 011 coverage audit)

| Capability | Status | Evidence |
|---|---|---|
| Job application from the posting page to "My applications" | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 (chromium/mobile/tablet) + `JobApplicationJourneyTest` |
| Hotel reserve → pending → cancel with reference | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + Hotels domain suite |
| Identity verification: masked number only, visible confirmation | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + `WaveIWalletKycTest` |
| Ride fare estimate, booking and the bound vehicle | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + `RideVehicleSelectionTest` 5/5 |
| Property viewing inquiry with a valid viewing date | VERIFIED | `e2e/uncovered-journeys.spec.ts` 3/3 + `ViewingTourSlotsTest` |
| Form labels bound to their controls (jobs, hotels, KYC, rides, property) | VERIFIED | cycle 011 `htmlFor`/`id`/`aria-label` pass; typecheck/lint/build clean |
| Remaining customer journeys (wallet top-up, food order, flight booking, healthcare appointment, learning enrollment, needs request→offer) | DISCOVERED (no browser coverage yet) | queued for the next coverage cycle |

## Admin and RBAC

| Capability | Status |
|---|---|
| Route-level permission gates on admin mutations | VERIFIED (3/3 sweep) |
| Granular permission catalog and role grants | VERIFIED (RBAC suites) |
| Domain admin CRUD breadth | VERIFIED | `AdminDomainCrudCoverageTest` 2/2 (2026-10-25) |
| Audit logging of sensitive mutations | VERIFIED for audited surfaces |

## Not feature work

External blockers (Turnstile, VAPID push, live FX, production Reverb) and
their disclosure live in `MASTER_REQUIREMENTS.md` and `SECURITY_REGISTER.md`.
