# EverythingNeed — Final Platform Audit & Handover

Date: 2026-11-22
Scope: full platform verification (guest smoke + perf, authentication, role matrix/RBAC, CRUD manageability, real image coverage), with live Playwright evidence against the running Laravel app.

## Environment and tools

| Item | Value |
|---|---|
| Project | `everythingneed-com/backend` |
| Stack | Laravel 13.34.0, Inertia, React/TypeScript, PostgreSQL 18 |
| PHP | 8.5.4 (XAMPP, `C:\xampp\php\php.exe`), OPcache CLI enabled |
| Node | 26.12.1 |
| Playwright | 1.63.0 (Chromium headless shell) |
| PostgreSQL client | `C:\Program Files\PostgreSQL\18\bin\psql.exe` |
| Web server | single `php -S 127.0.0.1:8000`, cwd MUST be `backend\public` |
| Browser automation | Playwright MCP + local `tmp_*.cjs` scripts |
| REA MCP | available (`rea`) — used earlier for artifact analysis; no new skills created |
| Skills present | `reverse-engineer-anything`, `skill-creator`, `customize-opencode` |

Server command (working, cwd `backend\public`):

```
set PHP_CLI_SERVER_WORKERS=8 && "C:\xampp\php\php.exe" -d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.validate_timestamps=1 -d opcache.memory_consumption=256 -d opcache.interned_strings_buffer=16 -S 127.0.0.1:8000 -t . "...vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
```

Windows ignores `PHP_CLI_SERVER_WORKERS`; the server is effectively single-process. Apache/nginx are not installed (`C:\xampp\apache\httpd.exe` absent), so no multi-worker reverse-proxy setup was introduced.

Caches: config/events/packages/services cached; `php artisan config:cache` re-run after the database config change. Route cache is impossible because routes contain closures.

## Validation results (final)

| Check | Result |
|---|---|
| Full audit (Phase A guest pages, Phase B auth, Phase C role matrix/RBAC) | **PASS=51, FAIL=0, INFO=5** |
| Phase D CRUD/RBAC suite | **PASS=20, FAIL=0** |
| Image DB/file verification | `total=380, local ok=327, external=53, missing=0` |
| Browser `<img>` render check | 0 broken images across `/`, `/services`, `/products`, `/merchant/catalog`, `/needs`, `/healthcare`, `/hotels` |
| Frontend build (`npm run build`) | green (1m34s); only vendor chunk >500 kB warning |
| PHP lint (`bootstrap/app.php`, seeders) | no syntax errors |
| Earlier static checks (prior session) | `tsc` 0 errors, `eslint` 0 errors |

Key audit evidence:
- All guest pages return 200 with correct landing; auth-gated pages redirect to `/login`.
- Superadmin login/logout PASS; role matrix login PASS for administrator, vendor, user, healthcare_admin, support, worker.
- `healthcare_admin` `/admin/users` → `/admin/healthcare/doctors` is correct RBAC behavior (verified, expectation corrected in harness).
- `merchants.catalog.view` is held by `super_admin`, `administrator`, `merchant` only; vendor/user API catalog 403 is correct (web UI view is a separate plain-auth route).

Phase D evidence:
- Superadmin: create/read/update/suspend/verify/restore/role-change user, role catalogue — all PASS.
- Vendor: product create (201, `draft` + approval queue), update, ownership checks — PASS.
- Non-vendor: vendor product create 403, admin user create 403 — PASS.
- Administrator: users list, roles list, merchant catalog API 200 — PASS.
- All test users/products created during Phase D were deleted after verification.

Performance (steady-state, measured):
- Before persistent DB connections: `pg_connect` 144–188 ms/request; API calls 0.9–1.9 s; DB sums 250–334 ms.
- After: API `/api/admin/roles` ~277–294 ms, `/api/admin/users` ~315–335 ms, `/admin/users` page ~525 ms server-side; DB sums 15–31 ms; boot ~180–215 ms.
- Browser DCL across guest pages 0.3–3.0 s in final audit; within the 3–5 s target including test-harness waits.

## Changes made this session

1. `config/database.php`: added `PDO::ATTR_PERSISTENT => true` to the `pgsql` connection; config cache refreshed. Rationale: local PostgreSQL handshake was ~150–190 ms per request while TCP connect was 1–5 ms and statements 1–5 ms.
2. `resources/js/lib/auto-translate/google.ts` + `resources/js/components/i18n/AutoTranslateBridge.tsx`: Google Translate widget is now lazy-loaded only when a non-source language is selected; built into `public/build`.
3. `resources/views/app.blade.php`: the bunny.net font stylesheet now loads on `window.load` (CSP nonce inline script + noscript fallback) instead of render-blocking head CSS.
4. Real object photos downloaded from Wikimedia Commons into `storage/app/public/seed/<folder>/<id>.jpg`; DB image columns pointed at them via 327 SQL UPDATEs. Covers products, services, vehicles, listings, rooms, menu items, categories, spare parts, health content, learn posts, banners, hotels, restaurants, courses, medicines, need items. Learn posts that already had YouTube thumbnails (53) were left external.
5. Temporary timing middleware used for diagnosis was removed; `bootstrap/app.php` restored and linted.
6. Audit scripts updated for correct expectations (auth-page smoke, role redirects, merchant view permissions, real navigation-timing perf metric).

## Login credentials (all password `Password1`)

69 active `@everythingneed.com` accounts. Representative roles:

| Email | Role |
|---|---|
| superadmin@everythingneed.com | super_admin |
| super@everythingneed.com | super_admin |
| admin@everythingneed.com | administrator |
| ops@everythingneed.com | platform_ops |
| security@everythingneed.com | security_admin |
| vendor@everythingneed.com | vendor_admin |
| vendormanager@everythingneed.com | vendor_manager |
| user@everythingneed.com | user |
| customer@everythingneed.com | user |
| healthcare@everythingneed.com | healthcare_admin |
| support@everythingneed.com | support_agent |
| supportadmin@everythingneed.com | support_admin |
| finance@everythingneed.com | finance_admin |
| wallet@everythingneed.com | wallet_admin |
| orders@everythingneed.com | orders_admin |
| payouts@everythingneed.com | payout_reviewer |
| refunds@everythingneed.com | refund_agent |
| inventory@everythingneed.com | inventory_manager |
| analytics@everythingneed.com | analytics_admin |
| analyst@everythingneed.com | analyst |
| auditor@everythingneed.com | auditor |
| cmseditor@everythingneed.com | cms_editor |
| content@everythingneed.com | content_manager |
| contentadmin@everythingneed.com | content_admin |
| learning@everythingneed.com | learning_admin |
| learnreviewer@everythingneed.com | learning_reviewer |
| marketplace@everythingneed.com | marketplace_admin |
| category@everythingneed.com | marketplace_admin |
| categoryadmin@everythingneed.com | category_admin |
| moderator@everythingneed.com | moderator |
| kyc@everythingneed.com | kyc_reviewer |
| needs@everythingneed.com | needs_admin |
| needsviewer@everythingneed.com | needs_viewer |
| building@everythingneed.com | building_admin |
| agriculture@everythingneed.com | agriculture_admin |
| food@everythingneed.com | food_admin |
| hotel@everythingneed.com | hotel_admin |
| transport@everythingneed.com | transport_admin |
| realestate@everythingneed.com | real_estate_admin |
| pharmacy@everythingneed.com | pharmacy_admin |
| jobs@everythingneed.com | jobs_admin |
| daniel.worker@everythingneed.com | worker |
| kojo.farmer@everythingneed.com | vendor |

Remaining worker accounts (all role `worker`, password `Password1`): abena.worker, adjoa.hire, akosua.electrician, ali.welder, ama.materials, ama.taxi, efua.mover, efua.painter, esi.hvac, grace.worker, kofi.architect, kofi.plumber, kofi.taxi, kojo.delivery, kojo.tiler, kwame.mason, kwame.worker, kwesi.builder, nana.hire, nana.inspector, selorm.freight, selorm.roofer, yaw.contractor, yaw.mover, yaw.worker — all `@everythingneed.com`.

Full machine-readable list was generated to `backend/tmp_credentials.txt` during the audit.

## Security notes

- No secrets were printed, logged, or transmitted; report contains only seeded demo credentials.
- Admin mutations passed RBAC/ownership checks in Phase D; vendor can only manage own products; non-vendors get 403.
- Login is rate-limited (`throttle:10,1`); turnstile is skipped only because no keys are configured.
- External runtime dependencies remaining: bunny.net fonts (non-blocking), YouTube thumbnails for 53 learn posts. All object photos are local.
- Persistent PDO caveat: stale pooled connections after a PostgreSQL restart surface as a lost-connection error; the connector retries once. Restart the PHP server to clear a stale pool if needed.
- Superadmin/demo credentials are for local development only; rotate before any deployment.

## Limitations / missing capabilities

- No Apache/nginx multi-worker proxy: Windows `php -S` is single-process; concurrent requests queue. Steady-state server timings remain within target, but a production deployment should use PHP-FPM or a real web server.
- Fresh `db:seed` reproducibility of the real photos is not fully wired: `database/seeders/assets/` is only partially populated. Current DB/files are correct; to reproduce on a fresh DB, copy `storage/app/public/seed/**` into the corresponding `database/seeders/assets/**` folders or extend the seeders.
- People avatars (doctors, service workers, profiles) remain glyph-style seeded avatars by existing design, not portrait photos.
- Screenshot images could not be visually inspected by the text-only model; verification relied on programmatic DOM checks (0 broken images) plus DB/file existence checks.

## Rollback

1. Persistent PDO: remove the `'options' => [PDO::ATTR_PERSISTENT => true]` block from `config/database.php`, then run `php artisan config:cache`.
2. Font loading: restore the two original `<link>` lines in `resources/views/app.blade.php` (`preconnect` + render-blocking stylesheet).
3. Translate lazy-load: restore the `loadGoogleWidget` import/effect in `AutoTranslateBridge.tsx` and the original `setGoogleLanguage` in `google.ts`, then `npm run build`.
4. Images: to return to generated placeholder art, null the affected image columns and re-run `PlaceholderImageSeeder` / `ProductImageSeeder`; the real JPEGs remain under `storage/app/public/seed/` until manually removed.

## Mobile dock enhancement (post-audit)

Changed `resources/js/components/Marketplace/BottomNav.tsx` and `resources/css/app.css`:
- The dock remains pinned with `fixed inset-x-0 bottom-0 z-[60] md:hidden`, now with `isolate`, iOS safe-area padding (`--safe-bottom`) and a top rim-light hairline. Verified `position: fixed` and unchanged viewport-anchored top (766 px on a 390×844 viewport) after scrolling 1200 px.
- All colours are theme-aware via the existing `dark`/`light` class on `<html>` (ThemeProvider follows `system` and explicit user choice). Verified in four browser contexts:
  - system light → `rgba(255,255,255,0.8)` bar, slate text;
  - system dark → `rgba(2,6,23,0.85)` bar, light text;
  - explicit `light` on a dark system → light bar;
  - explicit `dark` on a light system → dark bar.
- Icons upgraded to iOS-style 3D glass orbs: gradient + coloured glow on the active tab, frosted translucent inactive tabs, two specular highlight layers, ring/rim light, hover lift, `transform-gpu`, reduced-motion fallbacks, and 17–19 px responsive SVGs. Computed style confirmed active gradient, `scale(1.1)`, 2 gloss layers and 5 white SVG icons.
- `--dock-h` aligned from 64 px to the real 78 px so `--dock-clearance` correctly protects content and floating buttons from the dock.
- Verification: `npm run typecheck` clean, ESLint clean for the changed file, `npm run build` green, 4/4 browser assertions PASS, 0 console errors. (Full-project lint still reports 5 pre-existing errors in `lib/geo_master.ts` and `pages/auth/OtpVerify.tsx`, files unrelated to this change.)

## Evidence and cleanup

Evidence scripts (`tmp_full_audit.cjs`, `tmp_phase_d.cjs`, `tmp_verify_images.cjs`, `tmp_img_render_check.cjs`, etc.) and log files were used during verification. Durable evidence remains in `audit-reports/evidence/` and `docs/audit/second-pass/`. All root-level `tmp_*` probes were removed after copying the final-pass evidence to `audit-reports/evidence/final-pass/`.

## Final verification pass (post-build)

- Production build: `npm run build` green after the latest source changes.
- Duplicate Merchant Services card: fixed by `needSlug` dedupe in `resources/js/data/serviceCatalog.ts`; source seed duplicate was in `database/seeders/NeedCategoriesMasterSeeder.php`. Browser check on `/needs` shows one category/card with two intentional anchors (outer link plus `aria-label` action) sharing `/needs/merchant-services-supply`, with no console errors.
- Seeded images: `/services` 12/12 visible images loaded; `/products` 15/20 initially visible loaded and three sampled lazy-image URLs returned HTTP 200 in 0.019–0.035 s; no console/page errors. `/needs` uses no seed image rows.
- Static smoke: 80/80 public routes and 214/214 gated superadmin routes pass. Merged `tmp_smoke_superadmin.jsonl` has `bad=0`, `low=0`, `slowApi=0`. Two historical slow rows (`/jobs/profile` 36.4 s, `/settings/notifications` 12.6 s) were transient; isolated reruns completed in 3.3 s and 5.5 s.
- Parameterized smoke: 95 testable concrete URLs pass with `fails=0`, no 5xx, no slow rows (>10 s); max observed 9.0 s. Evidence: `tmp_smoke_param.jsonl`.
- Data-limited skips: 9 templates skipped (signed/external/no-data), 2 unresolved (`/orders/{id}`, `/orders/{id}/tracking` — empty `orders` table). Certificate download was excluded because no certificate belongs to the superadmin account (owner-scoped 404 is correct secure behavior). These require seeding via app CRUD flows to exercise.
- Bug fixed during this pass: web `NotFoundHttpException` no longer uses `redirect()->back()`, which self-looped on direct entries and Inertia reloads for missing/foreign-owned models. `bootstrap/app.php` now redirects authenticated users to their workspace landing and guests to `/`. API 404s remain JSON 404. Verified: `/account/support/{foreign-ticket}` and `/admin/orders/{foreign-order}` now land on `/admin/dashboard` without redirect loops; `/api/definitely-missing` returns JSON 404.
- Corrected resolver inputs: `/healthcare/providers/{id}` now uses doctor IDs, and `/taxa/*` values are lower-case slugs matching route constraints.
- PHP syntax check: `php -l bootstrap/app.php` clean. Full-project lint still has 5 pre-existing unrelated errors.

## Role-aware home links and admin navigation verification (2026-11-24)

- Shared `resources/js/lib/home-catalog.ts` now supplies fallback quick links to `CategoryGrid`; admin-owned database `quickLinks` remain authoritative when present and fall back only when empty/null. Dashboard receives the same values as the public home page.
- Hotel vertical light-mode gradient corrected to `from-violet-500 to-purple-600`.
- Admin registry now has 63 entries; six legacy paths stay aliases rather than duplicate sidebar items: `billing → finance`, `disputes → returns`, `guides → cms`, `healthcare → healthcare/doctors`, `system-settings → system`, `tickets → support/tickets`.
- Targeted tests: `home-catalog.test.ts` and `consoleNavigation.test.ts` pass; `ConsoleNavPermissionTest` passes (3 tests / 188 assertions); `HomeMerchandisingTest` passes (14 tests / 163 assertions); registry parity test passes.
- Playwright dashboard/public home icon-label parity passes on all configured projects: `chromium` 1 passed in 21.4s, `mobile` 1 passed in 12.3s, `tablet` 1 passed in 10.1s.
- Local server verification: `php artisan serve` on `127.0.0.1:8000` (PID 17536); `/` and `/up` return HTTP 200.
- Test authentication: re-running `php artisan db:seed --class=TestUsersSeeder --force` restored the seeded accounts. Web login succeeds; seeded demo password is `Password1`. The earlier failure `These credentials do not match our records.` was stale seed data, not an application defect.
- `npm run typecheck` clean.
- `npm run test:unit` passes: 120 tests.
- `npm run build` green.
- `npm run lint` now reports 0 errors and 34 warnings after fixing `lib/geo_master.ts` (`const` cache), replacing three `any` catch bindings in `pages/auth/OtpVerify.tsx` with `errorMessage`, and typing the sort state in `pages/needs/Category.tsx`. `audit-reports/**` is excluded from ESLint because it contains historical probe scripts, not application code.
- Storage caution: `storage/app/public/seed/` contains 2,197 files (180,326,768 bytes); `storage/app/public/uploads/` (239 files, 56,385,016 bytes), `storage/app/public/prescriptions/`, `storage/app/perf/`, `bootstrap/cache/config.php`, and `bootstrap/cache/events.php` are runtime/generated data and must not be committed. The local config cache contains environment-derived secrets and absolute paths.
