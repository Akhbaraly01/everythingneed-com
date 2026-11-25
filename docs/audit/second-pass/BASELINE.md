# EverythingNeed Second-Pass Baseline

Date: 2026-11-24
Repository: https://github.com/Akhbaraly01/everythingneed.com.git
Branch: `main`
Starting commit: `072134500dc68bb1454779ec6aa87de6590d5505`
Working tree at start: clean; no stashes.

## 1. Verified environment and repository facts

| Item | Evidence |
|---|---|
| PHP | `PHP 8.5.4 (cli) (built: Mar 10 2026 23:30:42) (ZTS Visual C++ 2022 x64)` |
| Node / npm | `v26.12.1` / `11.11.0` |
| Laravel | `Laravel Framework 13.34.0` |
| Database | PostgreSQL (`everythingneed`); `php artisan migrate:status` reports all migrations ran, none pending |
| Migrations / seeders / PHP test files | 186 / 49 / 340 |
| Registered routes | 1424 |
| Public storage link | `backend/public/storage` exists (Junction → `backend/storage/app/public`) |
| Local web server | `http://127.0.0.1:8000` responds: `/` 200, `/up` 200 |
| Frontend | Canonical React/TS source in `backend/resources/js`; no `frontend/` or `reference-admin/` duplicate directories |
| Module directories | 37 Laravel modules plus `Core/Actions`, `Core/DTOs`, `Core/Services`, `Core/Policies`, etc. |

## 2. Baseline test/quality evidence (captured before implementation)

- `npm run test:unit`: **120 passed / 20 files**, exit 0.
- `npm run typecheck`: exit 0.
- `npm run lint`: exit 0, **0 errors / 34 warnings** (unused imports/variables in unrelated pages).
- `php artisan test` full suite: completed through the `Admin*` suites; 3 suites failed:
  - `Tests\Feature\Admin\AdminDetailRoutesTest` — `order detail 404s for rows outside the own scope` returned 200 instead of 302.
  - `Tests\Feature\Admin\AdminNeedsConsoleTest` — three tests expected offer POST 201 but got 422. Root cause: HEAD deliberately excludes `STATUS_PENDING` from `NeedRequest::OPEN_STATUSES` so private review requests cannot receive offers; tests were creating requests and offering against them without moderator publication.
  - `Tests\Feature\Admin\AdminRoleAuthorizationSuiteTest` — numerous denied probes returned 429 instead of 403 because the anonymous API throttle was exhausted by the large probe loop. This is test-environment rate limiting, not a broken authorization gate.
- Targeted rerun after analysis: `AdminNeedsConsoleTest::test_admin_request_detail_includes_offers_and_events` passes when the request is published first (regression test needs updating to the privacy-correct contract).

## 3. What exists and works (verified from source/tests/docs)

- Auth/RBAC: 40 canonical roles, permission matrix seeder, admin console allow-sweep, audit console, RBAC hardening tests.
- Needs: dynamic category forms, private review queue, admin moderation/publish, offers/escrow/payout lifecycle, fraud flags, needs-scoped disputes, category-admin routing.
- Healthcare: five consultation modes in UI and backend, availability engine with DB exclusion constraints and transaction locking, healthcare aid, pharmacy/ prescription flows.
- Home: Inertia home page, home sections, quick links, banners, flash sales, product feed, merchandising seeders.
- 186 migrations applied; 49 seeders include catalogs, geo data, demo data, permissions, and test users.
- Extensive automated tests across Units, Feature, Admin, Needs, Healthcare, Learn, Products, Orders, Wallet, Merchant, and seeded-data concerns.

## 4. Verified gaps / defects at baseline

### Critical / high

1. **Needs privacy semantically depends on `OPEN_STATUSES` excluding `pending`.** HEAD is correct; do not re-add `pending`. Outdated tests that expect offers on a pending request must be rewritten to publish first. Additional privacy hardening needed:
   - DB column default is still `public` (`2026_10_15_000002_need_request_creation_fields.php:24`).
   - `duplicate()` copies the source visibility into a new draft; `transition('submit')` does not reset it to `review`.
   - `visibility()` permits owners to switch to public from any non-terminal status.
   - Public payload sanitizer leaves free-text fields (`answers`, `description`, requirements) unredacted.
2. **Home `GET /api/home/feed` is registered twice** (`routes/api.php:121` core controller and `Modules/Products/Routes/api.php:10` module controller). Only the last-registered core route is live; module tests assert the dead contract. `InfiniteProductFeed` has no AbortController/timeout, so a slow request leaves "See More" permanently disabled.
3. **Pharmacy prescription gate** accepts a bare uploaded file as an active empty prescription; Rx order checks only existence of any active prescription, not item-level coverage/expiry. No `pending_verification` state.
4. **Healthcare Aid donations** use read-modify-write on `raised_amount` without `lockForUpdate()`; public list exposes `user_id`, `idempotency_key`, `rejection_reason`; no disbursement lifecycle.
5. **Virtual-at-center doctors** created after migration can be listed as eligible with only `virtual_fee`, but booking requires `virtual_center_fee`; facility (`center_id`) is not manageable through doctor create/update.
6. **Seeded image reproducibility gap**: real photos exist under `storage/app/public/seed/**` and currently render, but `database/seeders/assets/` is only partially populated. `public/storage` is gitignored; a clean deploy must run `php artisan storage:link`. Seeders silently skip when GD is missing.

### Medium

- Healthcare center search is client-side over a 15-row page; server `q` filter absent; `doctor_count` counts doctors that the in-person availability query may reject.
- Emergency intake has no warning/acknowledgement; allergies/current medicines are unstructured free text.
- Random doctor assignment ignores selected `center_id`.
- Admin-created home sections can use unsupported slugs and are silently dropped by the storefront.
- Several admin audit gaps (offer delete, task cancel/restore, expiry sweep).

## 5. Documentation and tracker state

Existing historical docs: `backend/CURRENT_CHECKPOINT.md`, `backend/docs/audit/*`, `docs/engineering/*`, `backend/audit-reports/evidence/final-platform-audit.md`. This second-pass directory is newly created for the current implementation mission. Required trackers will be added/updated as work proceeds: `MASTER-IMPLEMENTATION-PLAN.md`, `MODULE-STATUS.md`, `MODULE-OWNERSHIP-RBAC.md`, module audits, `SECURITY-AUDIT.md`, `PERFORMANCE-AUDIT.md`, `TEST-RESULTS.md`, `BENCHMARK-REGISTER.md`, `BLOCKERS.md`, `FINAL-VERIFICATION.md`.

## 6. Preservation and release rule

No destructive DB commands (`migrate:fresh`, truncation, unapproved resets) will be used. All implementation work is local. Per the user's master prompt: **FINAL GITHUB PUSH: NOT PERFORMED — AWAITING USER'S BROWSER REVIEW AND EXPLICIT APPROVAL.** The pre-existing baseline commit `0721345` was already pushed before this mission began; no further push is authorized.
