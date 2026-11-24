# Needs FAQ Merge + Services Showcase + Home Restore — Evidence Audit

Date: 2026-11-21
Verifier: OpenCode agent (Playwright + psql + artisan)
Target: http://127.0.0.1:8000 (built bundle, `npm run build` green)

## 1. DB wipe incident, root cause, recovery

### Incident
Between 5:53–6:27 AM Nov 21 2026 the `everythingneed` database was wiped
(`migrate:fresh` at 6:27). Evidence timeline: 55 products / 40 vendors existed
at 5:02–5:53 AM; by 9:22 AM every key table was 0 rows
(products, courses, doctors, need_requests, need_categories, users, vendors,
hotels, job_posts, home_page_sections, carts). Symptom on the home page:
"Nothing here yet — Products, courses and doctors will appear once available."

### Root cause of the recovery blocker
Three pending migrations (`2026_11_20_090000/090001/090002`, geo
countries/states/cities) used **named classes inside
`namespace Database\Migrations;`**. Laravel's `Migrator::run()` calls
`requireFiles()` on all pending migrations, then `runUp` → `resolvePath` →
`getRequire` **requires each file a second time**. `getMigrationClass()`
returns the *un-namespaced* class name (`CreateGeoCountriesTable`), so the
`class_exists` guard misses the namespaced class and the second `require`
fatals with `Cannot redeclare class Database\Migrations\CreateGeoCountriesTable`.
All other 183 migrations use the anonymous-class style
(`return new class extends Migration`) and are unaffected.

### Fix applied
Rewrote the three geo migrations as anonymous-class style (no namespace).
`php artisan migrate --force` → all 3 DONE.

### Seed recovery
- `php artisan db:seed --force` completed every seeder up to `GeoSeeder`,
  which failed mid-transaction on a missing `geo_cities.attribution` column
  (seeder writes it; migration didn't declare it). Whole transaction rolled
  back — geo tables stayed empty, but **all earlier seeders had already
  committed** (their own transactions).
- `ALTER TABLE geo_cities ADD COLUMN IF NOT EXISTS attribution varchar;`
- Ran remaining seeders: `NeedCategoriesMasterSeeder` (21 root verticals),
  `HomeMerchandisingSeeder` — both DONE.
- `GeoSeeder` re-run in background completed: **geo_countries=250,
  geo_states=5,268, geo_cities=167,286** (cities_dup.csv ~6.4 MB with
  per-city state lookups + haversine linking; >10 min).

### Post-recovery counts (psql-verified)
| table | rows |
|---|---|
| products | 55 |
| courses | 5 |
| doctors | 6 |
| users | 82 |
| vendors | 5 |
| need_requests | 26 |
| need_categories | 20 (+21 root verticals) |
| home_page_sections | 15 |
| hotels | 5 |
| job_posts | 6 |

## 2. Home page restore (user request)

Empty state source: `resources/js/components/home/InfiniteProductFeed.tsx:60-64`
(`emptyTitle = 'Nothing here yet'`). Cause was empty DB, not a code regression.

Playwright `tmp_home_restore_test.cjs` on `/` after seed:
- `emptyVisible: false` — empty state gone
- product links: **65**; course links: 4; doctor links: 6
- "Add to cart" buttons: **48**
- console errors: **0** (fonts.bunny.net CDN noise excluded)
- headings render real catalog (Organic Compost, Ordinary Portland Cement,
  Ultrabook Laptop, Hybrid Maize Seeds, 55-inch Smart TV, …)

## 3. Guest 401 fixes (transportation + building services)

- `transportation/Index.tsx`: bookings fetch skipped when `!auth?.user`.
- `building-services/Index.tsx`: `loadServiceBookings()` skipped for guests;
  unused `eslint-disable` at line 172 removed.
- Gates: `npx tsc --noEmit` = **0**; `npx eslint` on both files = **0**;
  `npm run build` = **green** (EXIT=0, 1m39s).
- Re-test (`tmp_service_cards_test.cjs` R5): console errors=0,
  **401s=empty, 404s=empty** — previously failing with
  `/api/transport/bookings?per_page=10` + `/api/services/bookings/mine?per_page=10`.

## 4. /needs services showcase (user request)

Required placement: dynamic services after main service nav and before
nearby-empty, home-page-style cards, click-through to main pages,
responsive/dynamic/secure/reusable.

Section order after recovery (`tmp_needs_overview.cjs`, 26 sections):
`need-status-filter` → `need-section-service-nav` → `need-section-find` →
`home-need-carousel` → `need-section-submit` →
**`need-section-browse-categories` (27 cards)** → `need-section-activeRequests`
→ featuredServices → deals → workers → professionals → transportation →
hotels → construction → agriculture → food → jobs → realEstate → pharmacy →
healthcare → generalServices → **`need-section-nearby-empty`** → `needs-trust`
→ `need-section-faq` → `need-section-accordion` → footer.

All 16 service rails render real data between browse-categories and
nearby-empty. Cards are built from the shared catalog
(`resources/js/data/serviceCatalog.ts` → `buildServiceCatalog(categories)`,
16 base `SERVICE_ENTRIES` + DB root categories → 27 cards) rendered by the
reusable `ServiceCategoryGrid` (2/3/4 cols at sm/md/lg, min-h-156px equal
heights, overlay `a[aria-label]` links, hover transition).

### Test: `tmp_service_cards_test.cjs` — **9/9 PASS**
| # | check | result |
|---|---|---|
| R1 | mobile 2-col grid, >=16 cards, all linked, equal heights | PASS (27/27 linked, cols=2, h=156) |
| R2a | href inventory (allow 1 intentional shared dest) | PASS (27 links / 26 unique) |
| R2 | every card navigates to its own page | PASS (28/28 ok, incl. auth-gate bounce) |
| R3 | Requests pill → /needs/{slug} | PASS |
| R4 | search filters grid | PASS (27→1→27) |
| R5 | console clean, no unexpected 401/404 | PASS (0/empty/empty) |
| R6 | tablet 3 columns | PASS |
| R7 | desktop 4 columns, >=16 cards | PASS (cols=4) |
| R8 | hover transition present | PASS |

Notes:
- Intentional duplicate: **Tech Support** and **Professional Services** both
  → `/experts` (no separate tech-support page exists; both are expert
  directory categories — verified in `serviceCatalog.ts` lines 45/52 and
  `routes/web.php` `/experts` routes).
- One `waitForURL` race on an Inertia SPA navigation that had already landed
  was hardened in the test (post-hoc landed check), not an app defect.

## 5. FAQ merge + status filter — `tmp_needs_merge_test.cjs` — **15/15 PASS**

| # | check | result |
|---|---|---|
| T1 | status filter + FAQ + accordion + browse sections present | PASS |
| T2 | FAQ before footer | PASS |
| T3 | legacy 4-item accordion merged into 10-item FAQ | PASS (4/4 legacy present, 10/10 items) |
| T4 | all 10 FAQ items toggle open/close | PASS |
| T5 | accordion CTA href=/needs/request | PASS |
| T6 | mobile status strip slidable, 2 rows, 12 buttons | PASS (scrollW 528 > clientW 325) |
| T7 | all 12 status buttons aria-pressed exclusive | PASS |
| T8 | status filter actually filters Active-requests rail | PASS **non-vacuous**: before=6 → Completed filtered → rail hidden (-1) → All restored=6, rail present=true |
| T9 | categories 2-per-line mobile | PASS |
| T10 | category search | PASS (27→1→27) |
| T11 | category card navigates | PASS (/transportation) |
| T12 | console clean | PASS (0 errors, 0 failed) |
| T13 | desktop status filter wraps to 1 row, no h-scroll | PASS |
| T14 | desktop merged FAQ intact, 10 items, before footer | PASS |
| T15 | FAQ support link present | PASS |

T8 was previously vacuous (`rail present=false` with empty DB); after seed +
reset-to-All fix it exercises the real filter path.

## 6. Environmental notes (excluded from clean-console checks)
- `fonts.bunny.net` 504 (ORB-blocked CSS) — pre-existing external CDN outage,
  referenced in `resources/views/app.blade.php:183-184`.
- Chunk-size >500 kB vite warning — pre-existing, non-blocking.

## 7. Files touched this session
- `database/migrations/2026_11_20_090000_create_geo_countries_table.php` (anonymous-class rewrite)
- `database/migrations/2026_11_20_090001_create_geo_states_table.php` (anonymous-class rewrite)
- `database/migrations/2026_11_20_090002_create_geo_cities_table.php` (anonymous-class rewrite)
- `resources/js/pages/building-services/Index.tsx` (guest-gated bookings fetch; eslint-disable removed)
- `resources/js/pages/transportation/Index.tsx` (guest-gated bookings fetch)
- `resources/js/data/serviceCatalog.ts`, `resources/js/components/shared/ServiceCategoryGrid.tsx`,
  `resources/js/pages/needs/Index.tsx` (services showcase — earlier in session)
- `resources/js/components/needs/NeedsTrust.tsx` (FAQ merge — earlier in session)

## 8. Gates summary
- tsc: **0 errors**
- eslint (touched files): **0 errors, 0 warnings**
- vite build: **green**
- Playwright: service cards **9/9**, FAQ merge **15/15**, home restore verified
- DB: migrations 194/194, full seed complete (incl. geo 250/5268/167286)
- Final smoke: home `empty=false, addCart=48`; /needs `sections=20,
  activeRail=1`; console errors=0
