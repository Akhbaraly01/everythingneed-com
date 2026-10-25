# NEEDS Verification Report — TODO 26 (2026-10-15, updated 2026-10-22)

Status: **IMPLEMENTED AND VERIFIED** for TODOs 01–26. Nothing below is
claimed without the evidence cited beside it. The 2026-10-22 update closes
the formerly deferred directory/saves/attachments/shortlisting/pg_trgm items
and corrects the stale TZ and rating-signal notes.

## Acceptance per TODO

| TODO | Evidence |
|---|---|
| 01 audit | NEEDS_TODO_REGISTER §TODO 01; 48-test baseline green |
| 02 references | docs/research/NEEDS_REFERENCE_REGISTER.md (5 live sources, 6 rejections) |
| 03 domain | docs/architecture/NEEDS_DOMAIN_BOUNDARIES.md |
| 04 routes | register §TODO 04 (13 components exist, 48 hrefs resolve, 0 dead) |
| 05 forms | NeedCategoryFormsTest 7/7; 47-suite regression |
| 06 creation | NeedRequestCreationTest 3/3; review step + package nudge + provider directory invite picker |
| 07 lifecycle | NeedRequestLifecycleTest 8/8; idempotent submit + owner edit |
| 08 providers | NeedProviderVerificationTest 7/7; KYC-distinct approval; directory 6/6 |
| 09 listings | NeedListingModerationTest 6/6; two-step publish |
| 10 discovery | NeedDiscoveryTest 4/4; two unified-search leaks closed |
| 11 matching | NeedMatchingTest 9/9; explainable weights + review-rating signal |
| 12 offers | NeedOfferLifecycleTest 6/6; revisions, withdraw, expiry, single-winner, shortlist |
| 13 booking | NeedBookingTest 5/5; locks, partial unique index, UTC normalization |
| 14 comms | NeedCommunicationTest 4/4; bilateral chats, persisted notifies |
| 15 fulfillment | NeedFulfillmentTest 4/4; accept + agreed-price payout |
| 16 payments | NeedPaymentSyncTest 3/3; async listener; per-listener nonces |
| 17 trust | NeedTrustTest 4/4; task reviews, reports, responses, evidence |
| 18 workspace | NeedWorkspaceTest 3/3; edit (incl. clearing emptied fields/attachments)/duplicate/visibility/saved; provider saves + `/needs/providers` |
| 19 provider ws | NeedProviderWorkspaceTest 5/5; self-scoping + render |
| 20 admin ops | overview + category filter (console suite 14/14) |
| 21 RBAC | NeedsViewerRbacTest 4/4; roster 40; matrix doc |
| 22 reports | export privacy + audit (console suite 14/14) |
| 23 UI/a11y | scope/col, 44px targets, reduced motion; chains e2e green |
| 24 sec/perf | NEEDS_THREAT_MODEL.md; bulk preloads; private signed attachments 4/4; UTC TZ pin; pg_trgm indexes |
| 25 regression | full sequential sweep, all domains green (see below) |

## Regression totals (sequential, one process per run)

- Needs (19 files), Admin (36 files, 4 splits), WaveA–U, Journeys, Auth,
  RBAC, Payments, Reviews, Messaging, Search, Events, Security, Workspace,
  Healthcare, Learn, Products, Checkout, Orders, Wallet, Users, Vendors,
  Services, Bookings, Engagement, JobSeekers, Analytics→Upload domains:
  **all green, zero failures at close** (only own-goals encountered were
  parallel-run DB collisions and two stale role-count pins, both fixed and
  re-verified).
- tsc, eslint, vite build, vitest (47), Playwright admin-needs + chains:
  green.
- 2026-10-22 Needs slice (isolated `everythingneed_test_needs`, after the
  directory/saves/attachments/shortlisting/pg_trgm/edit-clear changes):
  **163 passed, 884 assertions**; `npx tsc --noEmit` clean; ESLint 0 errors.
  Isolation matters: a concurrent Healthcare agent was running
  `migrate:fresh` against the shared `everythingneed_test` database.

## Authorization attack coverage (Journey H)

Stranger/owner confusion on requests, offers, bookings, profiles, listings,
chats, disputes, reviews, saved items, workspaces, admin queues; expired/
withdrawn acceptance; self-escalation and RBAC grant probes; moderator
least-privilege — all refused with 401/403/404/422 as appropriate, pinned
in the suites above.

## Unresolved blockers

None inside NEEDS scope. Known external/adjacent limits:
Turnstile keys are still unprovisioned (the platform now **fails closed**
in production when they are missing — the auth endpoints answer 503
instead of accepting unverified logins); braces advisory (Tailwind v4);
live FX/VAPID/Reverb cutover pending.

## Formerly deferred items — now shipped

- Invite-adding UI + provider saves: `NeedProviderProfileController::directory`,
  `ProviderPicker`, `/needs/providers`, `SavedItemController` provider type
  (`NeedProviderDirectoryTest` 5/5).
- Signed-URL private request attachments: `NeedAttachmentController` +
  `NeedRequestController` path validation/resolution
  (`NeedPrivateAttachmentsTest` 4/4); workroom already used the same
  signed-storage service.
- DB session TZ pin: `config/database.php` sets `timezone` from
  `DB_TIMEZONE` (default UTC).
- pg_trgm search: migration adds the extension + five GIN trigram indexes,
  PostgreSQL-guarded and reversible.
- Review-rating signal in matching: already implemented and pinned by
  `NeedMatchingTest` (docs previously stale).
- Offer shortlisting: `shortlisted_at` + owner/admin toggle + UI
  (`NeedOfferLifecycleTest` 6/6).
- Milestone escrow ledger, hourly billing, arbitration → **shipped
  2026-10-21** (`need_milestones`, `need_timesheets`, dispute arbitration
  with an award/buyer-refund split; 14 new tests green). What remains is
  operational/legal (holding-funds licensing, arbitrator terms), not code.

Remaining operational (not code): provision Turnstile keys, live
FX/VAPID/Reverb cutover, and legal terms for escrow/arbitration.
