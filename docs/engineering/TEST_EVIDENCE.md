# Test Evidence Ledger

Only recorded here after a command was actually run. Each entry states scope,
isolation, and limitations. Timezone: local workstation, 2026-10-25.

## 2026-10-25 (cycle 004 — four consultation modes)

| Command | Scope | Result |
|---|---|---|
| `git status --porcelain` snapshot → `docs/engineering/baseline-2026-10-25.txt` | Session baseline | 452 pre-existing uncommitted files recorded |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Healthcare` (before changes) | Healthcare baseline | **118 passed / 477 assertions** |
| `npx tsc --noEmit` | Entire frontend | Clean (exit 0) |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Healthcare/SelfServiceVirtualConsultationTest.php tests/Feature/Healthcare/ProviderAvailabilityEngineTest.php` | Mode-3 persistence/eligibility + schedule authz | **22 passed / 84 assertions** |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Healthcare` (after changes) | Full Healthcare module | **125 passed / 501 assertions** |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Seed/` | Image + test-artifact seeders (adopted dependency) | **6 passed / 51 assertions** |
| `npx tsc --noEmit` / `npx eslint resources/js/pages/healthcare/VirtualConsultation.tsx e2e/healthcare.spec.ts` / `php -l` ×4 | Static checks | All clean |
| `npm run build` | Vite production build | Success (1m19s) |
| `npx playwright test e2e/healthcare.spec.ts --project=chromium --grep "consultation modes"` | New mode chain (first run) | **1 failed** — day buttons queried before async calendar render; fixed with visibility wait |
| `npx playwright test e2e/healthcare.spec.ts --project=chromium` | Full healthcare browser suite | **12 passed / 3.1m** (incl. `consultation modes` and `schedule publishing`) |

### What cycle 004 demonstrated

- Mode 1 (physical): booked **through the Book.tsx UI** — day + slot picker,
  real published slots, booking succeeds to the pay step.
- Mode 2 (virtual slot): API booking → `POST /appointments/{id}/video-room`
  returns a `join_url` (jitsi).
- Mode 3 (self-service virtual): the page now shows the professional's real
  published calendar; a booking made there persists date/time and the
  confirmation page renders them (previously dropped as `preferred_*`).
- Mode 4 (home visit): already chained by the `home-visit chain` test
  (unchanged this cycle).
- Schedule publishing: admin `PUT /api/doctors/{id}/availability` → rules
  readable on `GET /schedule` (owner/admin only) → public calendar serves
  available slots.
- Eligibility: booking a professional with no `virtual_fee` as virtual is
  refused with 422; the virtual directory excludes them too.

### Still not demonstrated

- Home-visit service-area validation: not implemented (deferred, product
  decision).
- Full-platform PHPUnit (~1773 historical) not re-run this cycle.
- Live external services (payments/Turnstile/VAPID/FX/Reverb) unchanged.

## Isolation

- Needs/Healthcare/authorization tests: `DB_DATABASE=everythingneed_test_eng`
  (created for this audit; distinct from the parallel agent's
  `everythingneed_test` and from the local dev database `everythingneed`).
- Playwright: uses the seeded local `everythingneed` database through
  `php artisan serve` on `127.0.0.1:8000` (Playwright-managed web server),
  because login fixtures live there. Never migrated/reseeded by these runs.
- Production build uses `public/build` and touches no database.

## 2026-10-23 (engineering control-room cycle)

| Command | Scope | Result |
|---|---|---|
| `$env:DB_DATABASE="everythingneed_test_needs"; php artisan test tests/Feature/Needs` (prior cycle) | Full Needs module | **163 passed / 884 assertions** |
| `npx eslint resources/js/pages/needs/Request.tsx` (prior cycle) | Needs edit form | Clean |
| `npx eslint resources/js/components/Marketplace/Header.tsx e2e/marketplace-header.spec.ts` | Drawer focus management | Clean (0 errors) |
| `npx tsc --noEmit` | Entire frontend | Clean |
| `npm run build` | Vite production build | Success, 2751 modules, 24.42s |
| `npx playwright test e2e/marketplace-header.spec.ts --project=chromium` | Header mobile/desktop, sidebar roles, focus trap | **8 passed / 1.9m** |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Security/AuthorizationCoverageTest.php` | Admin/user authorization coverage | **3 passed / 4 assertions** |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Healthcare` | Whole Healthcare module incl. uncommitted availability engine | **118 passed / 477 assertions** |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Healthcare/ProviderAvailabilityEngineTest.php` | Availability engine only | **15 passed / 60 assertions** |

## 2026-10-23 (cycle 002 — Home regression fix)

| Command | Scope | Result |
|---|---|---|
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/WaveD/WaveDHomeSectionsTest.php` | Home vertical sections payload + integrity | **8 passed / 137 assertions** (was 4 failing before the fix) |
| `npx eslint resources/js/pages/Home/Index.tsx resources/js/pages/Dashboard.tsx` | Restored Home UI | Clean |
| `npx tsc --noEmit` | Entire frontend | Clean |
| `php -l app/Http/Controllers/Web/HomePageController.php` | Controller syntax | Clean |
| `npm run build` | Vite production build | Success |
| `npx playwright test e2e/marketplace.spec.ts --project=chromium` | Public home/marketplace journeys, real seeded data | **13 passed / 2.5m** |

### What cycle 002 demonstrated

- The uncommitted Home rewrite had dropped the `sections` payload (4 failing
  `WaveDHomeSectionsTest` cases) and replaced healthcare/learning/services
  rails and admin section ordering with randomly-selected products under
  unrelated labels.
- Restoring `sections`, `homeSections`, `learning` and `healthcareCards` and
  the interleaved `InfiniteProductFeed` returns real per-vertical rows with
  real links (dailyDeals/featured/deals/services/jobs/hotels/transportation/
  food/agriculture/realEstate/buildingServices verified).
- Browser run confirms batch-to-section interleaving, banners/recently
  viewed ordering, icon row, navigation, register/login failure handling on
  the local seeded database.

### Not yet demonstrated

- Admin Home-sections ordering e2e (`e2e/admin.spec.ts` home-sections block)
  was not re-run this cycle.
- Healthcare UI e2e (`e2e/healthcare.spec.ts`) was not re-run this cycle; the
  availability UI files are concurrently modified and uncommitted.
- Full-platform PHPUnit (~1773 historical) was not re-run this cycle.
- Live payment gateways, Turnstile, VAPID push, live FX, production Reverb.
- Home section imagery quality beyond the seeder tests remains
  `IMPLEMENTED_UNVERIFIED`.

### Cycle 001 — what the passing tests demonstrated

- Mobile drawer: opens, anchors left, closes on Escape/backdrop, lists correct
  nav, traps Tab/Shift+Tab, focuses Close on open, returns focus to trigger,
  body scroll locked, `aria-expanded` synchronized.
- Authorization: every admin mutating route carries a role/permission gate;
  user-plane mutating routes are authenticated or explicitly allowlisted;
  guest role-gated admin requests return 401.
- Healthcare: publication rules, exceptions, breaks/buffers, timezones,
  group capacity, cross-session locking, database exclusion constraints,
  conflict responses without patient identity leakage, waitlist assignment,
  owner/admin schedule replacement, invalid window rejection, date-range
  limits, payment/idempotency, consultation workflow, privacy, labs, aid.

## 2026-10-23 (cycle 003 — Home privacy/imagery audit)

| Command | Scope | Result |
|---|---|---|
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Admin/HomeSectionManagementTest.php` | Home section CRUD, reorder, public props | **9 passed / 81 assertions** |
| `npx playwright test e2e/admin.spec.ts --project=chromium --grep "reorders and toggles home sections"` | Admin toggle through browser | **1 passed** (first attempt hit a transient blank login page; rerun passed) |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Seed/PlaceholderImageSeederVerticalsTest.php tests/Feature/Seed/ProductImageSeederTest.php tests/Feature/Architecture/NoDeadImageHostsTest.php` | Real-photo preference, generated fallback, no dead hosts | **6 passed / 32 assertions** |
| Local PostgreSQL audit | Active catalogue media | **41/41 active products** have `/storage` images and every file exists; 6 doctors, 9 services have images; hotels/restaurants/properties complete |
| `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/WaveD/WaveDHomeSectionsTest.php --filter=test_home_learning_rail_only_exposes_published_courses` | Draft-course privacy fix | **1 passed / 14 assertions** |
| `php -l` on controller and test | Syntax | Clean |

### Findings and fixes

- Home’s learning rail queried **all** latest courses; drafts could appear on
  the public Home. Fixed with `Course::published()` and regression-tested.
- Courses and other verticals with no photo fall back to generated,
  category-aware art; real photos in `database/seeders/assets/*` take
  precedence and custom/external URLs are never overwritten.
- All active products on the local seeded database resolve to existing local
  image files, so the original “wrong placeholder” complaint is not present.
- Missing thumbnails in the local DB belong to inactive/test-created rows,
  not the active catalogue.

### Still not demonstrated

- Home section imagery for every non-product rail at browser level (seeder
  tests prove source/fallback rules, not visual relevance).
- Healthcare UI e2e; full-platform PHPUnit; live external services.

## Historical evidence (not re-run this cycle)

Referenced for context only; treat as claims to re-verify before relying on
them: `docs/testing/NEEDS_VERIFICATION_REPORT.md`,
`docs/implementation/FINAL_COMPLETION_REPORT.md`,
`docs/implementation/MASTER_EXECUTION_PLAN.md`.

## Known environment quirks

- `npx tsc --noEmit` needs a generous timeout (600s on this machine).
- PowerShell `Set-Content` may rewrite line endings; prefer the editor tools.
- PostgreSQL 18 CLI: `C:\Program Files\PostgreSQL\18\bin\psql.exe`.
- Local dev DB has seeded accounts used by Playwright (`customer@`,
  `super@`, `vendor@everythingneed.com`).
