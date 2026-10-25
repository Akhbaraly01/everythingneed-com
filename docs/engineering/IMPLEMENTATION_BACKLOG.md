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
| LEARN-003B | LEARN-003 | Admin console has no editor for lesson `resources` (download links are API-only today) | Medium | DISCOVERED | Add resources rows to the LessonManager form in `admin/Learning.tsx` |
| ADMIN-001A | ADMIN-001/002 | Sweep admin routes for stored-but-unenforced permissions and missing audit on writes | High | DISCOVERED | Extend existing permission gate tests |
| SEC-003 | SEC-001 | Re-run object-level authorization probes across newly added endpoints | High | DISCOVERED | Focus on Home admin, healthcare availability, provider directory |
| PAY-004 | PAY-001/002 | Re-verify payment/refund idempotency after current tree changes | Medium | DISCOVERED | Existing payment suites |
| PERF-001 | cross-cutting | Find N+1 and unbounded lists introduced by recent Home/Healthcare changes | Medium | DISCOVERED | Query counts / pagination inspection |
| DOC-002 | DOC-001 | Keep journals/evidence current after each cycle | High | VERIFIED (per cycle) | Update after each plan |

## Recently completed (retain for audit)

| Task | Description | Status | Evidence |
|---|---|---|---|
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
