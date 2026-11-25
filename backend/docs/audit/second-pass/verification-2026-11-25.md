# Second Pass — Verification Addendum (2026-11-25)

Scope: healthcare center persistence, `/checkout` alias, mail-disabled web
registration, admin Needs category CRUD, and full Feature-suite triage.
Environment: local PostgreSQL `everythingneed`, Laravel 13, PHP 8.5.4,
Inertia/React build via `npm run build`. No production data was reset.

## 1. Completed and verified

### 1.1 Healthcare booking now persists the selected center

Root cause: `health_tickets` had no `center_id`; center selection existed only
in the request/UI and was lost after booking.

Changes:
- `database/migrations/2026_11_25_000001_add_center_id_to_health_tickets.php`
  (nullable uuid, FK `healthcare_centers` `nullOnDelete`, indexed). Applied to
  the local development database.
- `Modules/Healthcare/Entities/HealthTicket.php`: `center_id` fillable +
  `center()` relation.
- `Modules/Healthcare/Actions/BookAppointment.php`: rejects doctor/center
  mismatch with 422, center-filters random assignment, persists `center_id`.
- `resources/js/pages/healthcare/Consultations.tsx`: sends `center_id` for
  `physical` and `virtual_center`.
- `app/Http/Controllers/Web/HealthcarePageController.php` and
  `resources/js/pages/healthcare/AppointmentShow.tsx`: eager-load and render
  the center.

Automated evidence:
- `tests/Feature/Healthcare/HealthcareBookingsTest.php` — 12 passed,
  47 assertions (178.64 s), including the new
  `test_center_booking_persists_center_and_rejects_mismatched_doctor`.

Live browser evidence (customer account, real UI):
- Booking POST `/api/appointments` returned **201** with
  `center_id=49582775-250b-4155-92fb-046c013effa8` and ticket
  `HT-IDPKZTX8` (`2b6b1e54-174f-43df-ab05-b6c297ae49b5`, in_person, 08:30).
- Database: `HT-IDPKZTX8 | 49582775-... | Accra Central Medical Center |
  in_person`.
- Detail page `/healthcare/appointments/2b6b1e54-...` renders
  `CENTER Accra Central Medical Center`.
- Existing 08:00 slot correctly showed `booked`; 08:30 `available` was used.

### 1.2 `/checkout` alias

`routes/web.php` adds an authenticated `Route::redirect('/checkout',
'/orders/checkout', 302)->name('checkout')` before the real route.
Live check as customer: `/checkout` → `/orders/checkout` (200), no 404.

### 1.3 Mail-disabled web registration

`WebAuthController::register` auto-verified users but still redirected to OTP,
contradicting `config/verification.php` and `MAIL_ENABLED=false` in `.env`.
Now, when `verification.mail_enabled` is false, it logs the user in, regenerates
the session, audits `auth.register_completed`, and redirects to the dashboard.
OTP remains unchanged when mail is enabled.

The RBAC test predated this flow and ran with `MAIL_ENABLED=true` from
`phpunit.xml`; it now explicitly disables mail, matching the live default.

Targeted evidence:
- `AuthRbacHardeningTest::test_web_registration_assigns_default_user_role`:
  OK (1 test, 3 assertions).
- `AuthMailJourneyTest` mail-disabled registration + reset filter: 3 passed,
  19 assertions.

### 1.4 Admin Needs category CRUD

Verified via the authenticated admin API: create 201
(`80e4a3f4-2903-40d7-a487-a9f3b5f20afc`), list, update 200
(rename + deactivate), delete 200, then absent. Temporary row removed; category
count returned to 35. UI `/admin/needs` and all ten admin endpoints returned
200 for superadmin; customer access redirects to `/dashboard`.

## 2. Full Feature suite result (pre-registration-fix)

Command: full `Tests\Feature` run against `everythingneed_test`.

```
Tests: 12 failed, 2311 passed (15,350 assertions)
Duration: 3481.50s
```

Failures (12 tests in 11 classes):
1. `Admin\AuthRbacHardeningTest::web_registration_assigns_default_user_role`
   — fixed (test now mirrors mail-disabled default).
2. `Journeys\AuthMailJourneyTest::mail_disabled_web_registration_auto_verifies_and_reaches_dashboard`
   — fixed by the registration change.
3. `Architecture\FrontendPolicyTest` — native dialog in
   `pages/admin/merchant/Profiles.tsx:43`.
4. `Architecture\ModularMonolithTest` — dynamic `DB::table(...)` and
   Products service table ownership drift.
5. `Architecture\ModuleDependencyTest` — 11 cross-module references.
6. `Healthcare\LabDomainTest::pay_confirms_and_is_idempotent` — 422
   “Insufficient wallet balance”.
7. `Rides\DriverEarningsTest::earnings_aggregate_only_completed_fares` —
   `today` = 0, expected 25.
8. `Search\SearchVerticalTypesTest::needs_and_agriculture_types_return_real_rows`
   — needs search returned 0 rows.
9. `SecurityHeadersTest::web_response_carries_security_headers` —
   `geolocation=(self)` vs expected `geolocation=()`.
10. `Security\AuthorizationCoverageTest` — `POST api/geo/real` neither
    authenticated nor allowlisted.
11. `Security\AuthorizationCoverageTest` — unknown permission tokens:
    `messaging.tickets.view`, `settings.system.view`, `cms.guides.view`,
    `disputes.reviews.view`.
12. `WaveD\WaveDHomeSectionsTest::every_vertical_section_surfaces_real_rows_with_real_links`
    — `sections.deals` size 0, expected 1.

After the registration fix, items 1–2 pass targeted. Items 3–12 remain open;
they are outside the changed healthcare/checkout paths and require separate
triage (architecture policy, wallet seeding, search indexing, header policy,
security coverage, home deals section).

## 3. Open risks / follow-ups

- Exhaustive RBAC/IDOR matrix and account CRUD were not completed in this run;
  rely on `AdminAuthorizationMatrixTest` (passing) plus targeted checks above.
- `virtual_at_center` bulk availability still returns `meta.count=0` while the
  center doctor list returns 5 — investigate before release.
- `/api/geo/real` is an unauthenticated mutating route per the coverage test.
- Deals section empty on Home; needs search returns nothing.
- Native `confirm` in merchant admin violates the UI policy.
- Architecture guards are red; decide whether to allowlist intentional
  commerce/merchant dependencies or refactor.
- Two untracked seed PNGs appeared under `storage/app/public/seed/` during the
  full suite; not part of this change and not committed.

## 4. Rollback

- Migration: `php artisan migrate:rollback --step=1` (drops FK/index/column).
- Code: revert the listed files in this commit; the frontend rebuild is
  required after reverting TSX.
- Registration: restoring the old OTP redirect will re-break mail-disabled
  registration tests and lock out local signups without a mailer.

## 5. Release gate

All changes are local and uncommitted at the time of writing except this
commit. Do **not** push to `origin/main` until the owner reviews the live
browser experience and approves.
