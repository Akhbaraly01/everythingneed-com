# Implementation Journal

Newest entries first. Each cycle: baseline → plan → change → evidence →
re-audit → next plan.

## 2026-10-25 — Cycle 004 (Plan 004): four consultation modes verified

### Baseline observed
- Healthcare feature suite 118/118 (477 assertions) on
  `everythingneed_test_eng`; `tsc --noEmit` clean; 452 uncommitted files
  snapshotted to `baseline-2026-10-25.txt`.
- Mode-3 self-service virtual form sent `preferred_date`/`preferred_time`,
  which `BookAppointmentRequest` did not validate → values silently dropped;
  confirmation showed "To be scheduled".
- `BookAppointment` had no per-type eligibility check: a doctor with no
  `virtual_fee` could be booked as virtual and charged the in-person fee.
- `GET /api/doctors/{id}/schedule` was only controller-guarded with no
  authorization regression test.
- No e2e booked a virtual slot, drove the Book.tsx calendar, or exercised
  the self-service virtual page beyond chip rendering.

### Changes
1. `BookAppointmentRequest`: `prepareForValidation()` folds `preferred_*`
   into `appointment_date`/`appointment_time`; both aliases validated with
   the same date/regex rules.
2. `BookAppointment`: virtual bookings now require `virtual_fee > 0`
   (mirrors the directory filter), otherwise 422 with a clear message.
3. `pages/healthcare/VirtualConsultation.tsx`: replaced the free-form
   preferred-time inputs with the real published-availability calendar
   (`GET /api/doctors/{id}/availability?consultation_type=virtual`), day +
   slot pickers, 409 handling, and submission of canonical
   `appointment_date`/`appointment_time`. The page now matches the required
   mode-3 flow (see availability → select a valid slot).
4. New `SelfServiceVirtualConsultationTest` (5 tests): preferred window
   persists; canonical keys win over aliases; no-virtual-fee doctor refused;
   non-published slot rejected; directory only lists virtual-fee doctors.
5. `ProviderAvailabilityEngineTest` +2: owner/admin-only raw schedule read;
   guests 401.
6. `healthcare.spec.ts` +2 chains: consultation modes (in-person booked
   through the Book.tsx UI, virtual slot → video-room `join_url`,
   self-service virtual through the page with confirmation showing the
   chosen date/time) and schedule publishing (admin PUT → rules readable →
   public calendar serves available slots).

### Evidence
- Healthcare feature suite: **125 passed / 501 assertions**.
- New/updated targeted tests: **22 passed / 84 assertions**.
- Healthcare e2e (chromium): **12 passed**, including the 2 new chains.
- Seed suite (adopted `TestDataArtifactSeeder` dependency): 6/6.
- `tsc --noEmit` clean; targeted eslint clean; `php -l` clean; Vite build ok.

### Re-audit
- One e2e failure during development (mode-3 day buttons queried before the
  async calendar render) fixed with an explicit visibility wait — not a
  product defect.
- Home/Needs/Learn files untouched this cycle.
- Home-visit **service-area validation remains absent** (free-text address)
  → new backlog entry, deferred pending a product decision on coverage areas.

### Next
- Plan 005: `NEEDS-006A` dead ends (transport custom request always 422,
  building `worker_id` dropped, booking rows unlinked, agriculture workers
  empty, experts rail mislinks, carousel slug).

## 2026-10-23 — Cycle 003: Home privacy and imagery audit

### Findings
- Public Home’s `learning` rail used `Course::orderByDesc()` with no status
  filter: draft courses could be exposed to guests (content privacy issue).
- Active catalogue imagery is healthy: 41/41 active products point to real
  local files that exist; doctors and service definitions all have images;
  hotels/restaurants/properties are complete.
- Generated fallback art is category-aware and never impersonates a specific
  photo; real seeder assets win when present.

### Changes
- `HomePageController::learningCards()` now uses `Course::published()`.
- Added `WaveDHomeSectionsTest::test_home_learning_rail_only_exposes_published_courses`.
- Removed a duplicate docblock above `healthcareCards()`.

### Evidence
- New regression test: 1/1 (14 assertions).
- `HomeSectionManagementTest`: 9/9 (81 assertions).
- Admin toggle e2e: passed.
- Image seeder + dead-host suite: 6/6 (32 assertions).
- Local DB media audit: 41/41 active product images exist.

### Re-audit
- The restored Home rails continue to pass WaveD + marketplace suites.
- No Needs/Healthcare files were modified.

### Next
- `HEALTH-001A`: browser verification of the four consultation modes.
- `LEARN-003A`: non-video lesson rendering audit.
- `NEEDS-006A`: breadth of human-needs verticals.

## 2026-10-23 — Cycle 002: Home regression fix (sections payload + rails)

### Baseline observed
- Uncommitted Home rewrite had replaced the admin-ordered per-vertical rails
  and the `sections` payload with randomly chosen products displayed under
  unrelated section labels (e.g. a "Jobs" heading over random products).
- `WaveDHomeSectionsTest`: 4 failing (missing `sections.dailyDeals`, etc.).
- `Dashboard.tsx` imported the removed `HomeFeedSection` type.

### Changes
1. `app/Http/Controllers/Web/HomePageController.php`
   - restored `'sections' => $this->sections()` in `marketplaceData()`;
   - removed the random `homeFeedSections()` / `randomSectionProducts()`
     helpers so Home no longer runs six random product scans per request.
2. `resources/js/pages/Home/Index.tsx`
   - restored admin-ordered rails (healthcare via `healthcareCards`, learn via
     `learning`, plus every `sections.*` vertical) interleaved between cartable
     product batches through `InfiniteProductFeed`;
   - restored `TripleBanner` trending block; kept translator-based titles;
   - added stable React keys for rails.
3. `resources/js/pages/Dashboard.tsx`
   - reverted to the `learning` / `healthcareCards` / `sections` contract.

### Evidence
- `WaveDHomeSectionsTest`: **8/8, 137 assertions** (previously 4 failing).
- `marketplace.spec.ts` chromium: **13/13** incl. home batch/section
  interleaving and real-data assertions.
- `tsc`, targeted ESLint, `php -l`, Vite build all clean.

### Re-audit / regressions
- Marketplace and header suites remain green after the restore.
- No Healthcare or Needs files were touched in this cycle.
- `HOME-003A` still open: the admin Home-sections ordering e2e was not re-run.

### Next
- Admin Home-sections ordering verification (`HOME-003A`).
- Healthcare consultation-mode UI e2e (`HEALTH-001A`).
- Home imagery quality audit (`HOME-001B`).

## 2026-10-23 — Cycle 001: control room, drawer accessibility, Healthcare audit

### Objective
Bootstrap the persistent engineering memory required by the master directive,
then close the highest actionable UX/accessibility gap and verify the most
critical concurrently-modified domain.

### Baseline observed
- Large uncommitted tree: Healthcare availability engine (new service, entities,
  tests), Home imagery/seeders, Needs hardening, header drawer.
- No `docs/engineering/`; existing plans/reports overstate verification.
- No `docs/engineering` conflict with any other agent.

### Changes
1. Created `docs/engineering/` with requirements, backlog, journal, test
   evidence, security register, feature catalog, and index.
2. `backend/resources/js/components/Marketplace/Header.tsx`:
   - initial focus moves to the drawer Close button;
   - Tab/Shift+Tab cycle within the drawer;
   - focus returns to the menu trigger on close;
   - existing Escape/backdrop/scroll-lock/`aria-expanded` behavior retained.
3. `backend/e2e/marketplace-header.spec.ts`: added focus-trap/focus-return test.
   No Healthcare or Home files were edited.

### Evidence
- Header Playwright: 8/8 (chromium), including new focus test.
- `tsc --noEmit`: clean; targeted ESLint: clean; Vite build: success.
- Authorization coverage: 3/3.
- Healthcare suite: 118/477 (includes 15/60 availability-engine tests).

### Re-audit / regressions
- Full header spec still green; no unrelated selector or navigation breakage.
- Authorization suite green with the present (uncommitted) routes.
- Healthcare backend green; availability UI remains uncommitted and was not
  browser-verified to avoid racing the parallel agent.

### Open / next
- Verify Home data/imagery against seeded runtime (`HOME-001A`).
- Healthcare UI e2e and four consultation modes (`HEALTH-001A`).
- Continue authorization/privacy sweep on new endpoints (`SEC-003`).
- Then remaining human-needs breadth (`NEEDS-006A`) and Learn non-video
  lessons (`LEARN-003A`).

### Limits
- Concurrent uncommitted work limits ownership of Healthcare/Home.
- No live payment/Turnstile/VAPID/FX/Reverb credentials.
- This session cannot claim six elapsed hours; it records only executed work.
