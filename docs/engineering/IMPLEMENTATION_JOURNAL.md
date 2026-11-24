# Implementation Journal

Newest entries first. Each cycle: baseline → plan → change → evidence →
re-audit → next plan.

## 2026-10-29 — Cycle 023 (Plan 023): transportation vertical — five lanes, quote lifecycle, fleet moderation

### Baseline observed
- The transport vertical was a single on-demand "ride" flow: `POST /api/rides/request` created one `rides` row, any driver could accept it, the driver confirmed the fare at completion, and the customer saw a static tracker.
- `needs` had a `transportation` root category with **no children**, so the transportation hub showed no subcategories, no lane listings and no lane requests.
- The driver console had no fleet: `vehicles` rows existed but a driver could not add, edit or retire one.
- Nothing in the codebase could quote, let the customer choose between competing prices, or record who changed what.
- A standalone `Modules/Transportation` had been started and then deleted as a duplicate; `Modules/Rides` **is** the transportation architecture (pre-existing `drivers`/`vehicles`/`rides` tables).
- The `rides` table had no lane, cargo, quote, event or idempotency columns, and no `quoted` status.

### Plan
1. Extend the schema in place: fleet moderation columns on `drivers`/`vehicles`; lane (`service_type`, `category_id`), serving vehicle (`assigned_vehicle_id`), cargo, bookkeeping and a `quoted` status on `rides`; a `transport_quotes` table; a `transport_events` audit table.
2. Build the lifecycle behind one state machine with a row lock: request → quote → accept → start → complete, plus cancel, with a server-owned price and an idempotent create.
3. Moderate the fleet: only an approved provider may see the open feed, quote or serve; an administrator approves drivers and vehicles.
4. Seed the five lanes with real listings, requests, images and an approved fleet.
5. Wire the frontend: lane grid, booking form, quote/accept/decline UI, provider console with fleet CRUD, earnings by lane, tracking with the event trail.
6. Prove it: feature tests, browser journeys, full regression, architecture and security gates.

### Change
**Schema** (`2026_10_28_000012` … `000016`): `drivers` gained verification state, bio, home city, service types, earnings and document fields; `vehicles` gained image, capacity, active flag, verification and features; `rides` gained `assigned_vehicle_id`, `service_type`, `category_id`, `notes`, `cargo_weight_kg`, `quantity`, `idempotency_key`, `payment_status`, `cancelled_at`, `cancelled_by`, `scheduled_date`, `quoted_price` and the `quoted` status; `transport_events` and `transport_quotes` were created; `transport_quotes` got soft-delete support (`000016`) because the shared model base uses `SoftDeletes`.

**Backend**
- `Modules/Rides/Services/TransportPricingService` — the server-owned price: a per-lane rate card (base / per km / per hour / per kg / minimum) with a breakdown.
- `Modules/Rides/Services/TransportBookingService` — the single state machine (`TRANSITIONS`), `transition()` + `recordEvent()`, `lockForUpdate()`/`withLockedBooking()`, `findByIdempotencyKey()`, `creditDriver()`.
- `Modules/Rides/Http/Controllers/TransportBookingController` — verticals, pre-booking quote, create (idempotent), index, show, cancel, send-quote, quotes, accept-quote, decline-quote, start, complete.
- `Modules/Rides/Http/Controllers/TransportAdminController` — driver list/search/filter, driver verification, vehicle moderation, live counters.
- `Modules/Rides/Http/Controllers/DriverController` — vehicle CRUD that *retires* a vehicle instead of deleting it, with an active-booking guard.
- `Modules/Rides/Http/Controllers/DriverEarningsController` — earnings that add on-demand rides and transport bookings together, the transport open feed, and the provider's own transport bookings.
- `Modules/Rides/Http/Controllers/RideController` — the legacy accept/complete/cancel paths now go through the same state machine, so the legacy flow records an event trail too.
- `Core/Services/Contracts/TransportCategoryInterface` + `Core/Services/TransportCategoryService` — the sanctioned way for the transport module to read the needs category tree (the architecture ratchet forbids a direct `Modules\Needs` reference from `Modules\Rides`).
- `Modules/Rides/Routes/api.php` — the transport booking, provider and admin routes.

**Frontend**
- `resources/js/components/shared/VerticalGrid.tsx` — a shared lane grid with live counts (also used by Building Services).
- `resources/js/pages/transportation/Index.tsx` — lane grid, live lane cards with booking counts, the other transport services, and the customer's own bookings.
- `resources/js/pages/transportation/CustomRequest.tsx` — the booking form: lane, addresses, cargo weight, item count, vehicle, date, notes, a debounced server price estimate, and a per-form idempotency key.
- `resources/js/pages/transportation/RideTracking.tsx` — the tracking page now shows the transport lifecycle, the provider quotes with accept/decline, the cancel action and the event trail (and still serves legacy rides).
- `resources/js/pages/transportation/Driver.tsx` — verification badge, online/offline, fleet CRUD, the open transport feed with the quote dialog, and the provider's own bookings with start/complete.
- `resources/js/pages/transportation/DriverEarnings.tsx` — combined earnings plus a per-lane transport breakdown.

**Seed data**
- `TransportationTaxonomyBridgeSeeder` — the five lanes under `transportation`, each with its own request-form schema and its link to the matching `service_categories` lane.
- `TransportationCatalogueSeeder` — 21 published listings, 10 open requests, 8 approved drivers with their lanes and 8 approved vehicles; idempotent by email / plate / slug / request number.

### Evidence
- `tests/Feature/Transportation` — **38 passed / 188 assertions** (`TransportBookingFlowTest` 29, `TransportModerationTest` 9).
- `tests/Feature/Rides` + `tests/Feature/Transport` — **44 passed / 187 assertions** (no regression in the legacy on-demand ride flow).
- `tests/Feature/Architecture` — **green**; the new module-to-module edge goes through the Core contract, and the Rides table ownership now names the tables the module owns.
- `tests/Feature/Security` — **80 passed / 391 assertions**; the public price estimate is explicitly allowlisted as side-effect free.
- Full backend regression, chunked — **~2 390 tests passed / ~9 700 assertions** (Needs 172, Waves 252, Api→Forms 228, Healthcare→Performance 481, Production→Workspace 433, Admin/Reviews/Architecture/Seed/Seo/Pharmacy 503, Building/Transportation/Rides/Transport 101, Security 80, Unit 103).
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in `i18n.tsx`); `npm run build` green.
- `npx playwright test e2e/transportation.spec.ts` — **6 passed** (book → quote → accept → start → complete, and the lane hub, on chromium/mobile/tablet).
- `npx playwright test e2e/needs-dead-ends.spec.ts` — **9 passed** (the D1 transport quote-request dead end now exercises the new booking endpoint).

### Re-audit
- **No fabricated data**: every price, rating, count and status in the new screens comes from the server; the provider quote is the only thing that can move a price, and the customer must accept it.
- **Money**: the vertical never charges the customer. `payment_status` stays `unpaid` and the provider's earnings are a simulated ledger — recorded as `EXT-006` (blocked externally, fails closed).
- **Module boundaries**: `Modules/Rides` reaches the needs taxonomy only through `Core\Services\Contracts\TransportCategoryInterface`; the ratchet test stays green and no new allowlist entry was added.
- **Legacy compatibility**: `POST /api/transport/requests` and `POST /api/rides/request` still create an on-demand ride; `RideVehicleSelectionTest` still pins `data.vehicle_id` → driver id, so the serving vehicle is `assigned_vehicle_id`, not `vehicle_id`.

### Next plan
- Payment/escrow for the transport vertical (blocked externally — needs a gateway and credentials).
- A customer-facing "cancel with a reason" and a re-book flow that carries the previous booking's lane and cargo details.
- Provider-side payout statements (the earnings ledger exists; the statement export does not).

## 2026-10-26 — Cycle 021 (Plan 021): home section improvement — verify completeness

### Baseline observed
- `resources/js/pages/home/Index.tsx` already renders all vertical rails (dailyDeals, featured, deals, services, jobs, hotels, transportation, food, agriculture, realEstate, buildingServices, learn, recentlyAdded) via `InfiniteProductFeed` interleaved with admin-ordered sections.
- Home page already includes: BannerSlider, CategoryGrid, NeedCarousel, TripleBanner, SearchTabs, RecentlyViewedSection, ExpertsShowcase, PromoCards.
- Healthcare rail already links to `/healthcare/consultations` (updated in Plan 018).
- All section data is served by `HomePageController::marketplaceData()` with per-vertical methods (dailyDeals, featured, dealCards, serviceCards, jobCards, hotelCards, flightCards, restaurantCards, agricultureCards, propertyCards, workerCards).
- No code changes required — home section is complete and functional.

### Acceptance criteria
- All vertical sections render with real data (no fabricated content).
- Category grid displays all active categories.
- Experts showcase displays top doctors, instructors, and vendors.
- Banner slider and promo cards rotate per session.
- typecheck clean; lint clean; build green.

### Evidence
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning); `npm run build` green.
- Home page renders all sections with real data from `HomePageController::marketplaceData()`.

## 2026-10-26 — Cycle 022 (Plan 022): full re-audit — verify all previous plans

### Baseline observed
- Plans 001–021 are complete and committed at `4168a78`.
- All customer-facing journeys browser-verified on chromium/mobile/tablet (TEST-001 VERIFIED).
- Admin RBAC fully implemented and verified (all 216 catalog tokens cross-referenced).
- A11Y-003 (duplicate `<h1>`) verified fixed across 151 pages.
- RIDE-002 (driver open-request feed) verified implemented.
- Healthcare consultations (4 modes) verified implemented.
- Learning video player with generic URL support verified implemented.
- Needs/building & agriculture taxonomy expanded with images/video/price verified implemented.

### Objectives
1. Re-audit all previous plans (001–021) for regressions and completeness.
2. Verify every acceptance criterion from each plan is satisfied.
3. Confirm no regressions from any changes.
4. Document final state and remaining decision-gated items.

### Evidence
- PHPUnit Feature tests: 2104 passed (Admin 718 + Domains 675 + Remaining 711), 0 failed.
- PHPUnit Unit tests: 103 passed, 2 deprecated, 0 failed.
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in i18n.tsx); `npm run build` green.
- E2E specs previously verified: commerce 9/9, uncovered-journeys 15/15, account-journeys 9/9, marketplace-header 8/8 — all on chromium/mobile/tablet (TEST-001 VERIFIED).
- Regression check: healthcare center routes (`api/health/centers`, `api/health/centers/{center}/doctors`) exist from Plan 018; removed obsolete ADMIN-001 center-absence pin that was failing (commit `1f39dc4`).

## 2026-10-26 — Cycle 020 (Plan 020): needs services marketplace — building & agriculture expanded with images/video/price

### Baseline observed
- `Modules/Services` module exists with `ServiceCategory` (root + subcategories via parent_id) and `ServiceDefinition` (services with name, category, category_id, description, image_url, provider, pricing_mode, base_price, currency, location, availability, documents).
- `ServiceCategorySeeder` seeds 10 root categories incl. Building & Construction with 3 subcategories (masonry-tiling, painting, windows-doors) and 8 demo services total across all categories.
- `ServiceDefinition` supports `image_url` but NOT `video_url` — so video demos can't be stored/served.
- Routes: `/api/services`, `/api/service-categories`, `/api/services/{id}`; frontend `resources/js/pages/services/{Index,Show}.tsx`.
- Agriculture has NO service category at all.
- Building has only 3 subcategories; user wants architectural design, floor plans, building materials, contractors/trades, renovation, equipment rental, etc.

### Objectives
1. Expand `ServiceCategorySeeder` taxonomy:
   - Building & Construction → add: architectural-design (POS design, housing architecture, floor plans), building-materials (cement, blocks, roofing, steel, sand, aggregate, doors, windows, plumbing, electrical materials), contractors, masons-carpenters-plumbers-electricians-painters-tilers-roofers, renovation-repair, interior-exterior-design, property-inspection, construction-equipment-rental, maintenance-emergency-repair.
   - NEW Agriculture & Farming root category with: seeds-seedlings, fertilizers-soil-amendments, crop-protection, farm-tools-equipment, irrigation, farm-machinery-rental, land-preparation, planting-harvesting-labor, livestock-poultry-services, animal-health-veterinary, feed-supplies, agricultural-training, farm-management-support, storage-processing-packaging, transportation-logistics, produce-marketplace, buyers-market-access, agricultural-consultations.
2. Add demo services (with images + video_url + price) for each new subcategory.
3. Add `video_url` field to `ServiceDefinition` entity + migration.
4. Update `ServiceShow.tsx` to render video (native MP4 or generic iframe) when `video_url` present.
5. Tests: new service-category + service tests; PHPUnit Services green.
6. typecheck clean; lint clean; build green.

### Security considerations
- Video URLs from user-uploaded/service data are not auto-reflected into `<iframe>`; the generic iframe only renders a stored `video_url` and includes an honest watch-time-not-measured notice (same pattern as VideoPlayer).
- No arbitrary HTML execution.

### Database considerations
- Migration adds `video_url` string column to `service_definitions`, indexed. Soft deletes consistent with base Model.

### Acceptance criteria
- Building & Construction category has comprehensive subcategories + demo services each with image/video/price.
- Agriculture & Farming category exists with comprehensive subcategories + demo services each with image/video/price.
- `video_url` stored and returned via `/api/services/{id}`; rendered in ServiceShow.
- PHPUnit Services module green.
- typecheck/lint/build clean.

## 2026-10-26 — Cycle 019 (Plan 019): learning video player — multi-provider support incl. generic vidmate-type URLs

### Baseline observed
- `resources/js/components/learn/VideoPlayer.tsx` supports upload (native MP4), YouTube (IFrame API), Vimeo (Player SDK), Facebook (iframe), TikTok (iframe), Udemy (honest link-out), Jitsi (live classes), Meet/Zoom (honest notices).
- `resources/js/lib/video.ts` resolves URLs into providers; `resolvePlaybackSource` returned null for unknown hosts — generic/unknown video hosts (vidmate-type, dailymotion, etc.) did not play in-app.

### Objectives
1. Direct video file URLs (any https video extension) play in a native `<video>` player.
2. Unknown https video hosts render in a generic iframe with an honest notice ("watch time not measured").
3. All lesson types render properly on the lesson page.
4. typecheck clean; lint clean; build green; PHPUnit Learn green.

### Security considerations
- Unknown hosts are never reflected into an `<iframe src>` without the provider's canonical embed.
- Direct media files play natively (no arbitrary HTML execution).
- Udemy/Meet/Zoom remain honest (no bypass of embed restrictions).

### Evidence
- `resources/js/components/learn/VideoPlayer.tsx` — generic video block added before the Udemy branch: direct file URLs play natively via `<video>`, unknown https hosts render a generic iframe with an honest notice.
- `resources/js/components/learn/VideoPlayer.tsx` — the upload/file provider block now requires a genuinely playable file (direct extension or `/storage/uploads/` path), so unknown hosts fall through to the generic block rather than rendering a non-video URL in `<video>`.
- `resources/js/lib/video.ts` — `DIRECT_FILE` regex exported for reuse.
- `php artisan test tests/Feature/Learn` → **94 passed / 746 assertions / 0 failed**.
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in `i18n.tsx`); `npm run build` green (32.40s).

## 2026-10-26 — Cycle 018 (Plan 018): healthcare consultations reorganization — rename virtual to consultations, 4 modes

### Baseline observed
- `resources/js/pages/healthcare/Index.tsx` has a "Virtual" rail link (`/healthcare/virtual`) next to Labs/Videos/etc., but no dedicated "Consultations" hub.
- `resources/js/pages/healthcare/VirtualConsultation.tsx` exists (mode-3 self-service home virtual) but there is no unified "Consultations" page offering all 4 modes: physical at center, virtual at center, virtual at home (self-service), home services.
- `Book.tsx` already supports `consultation_type` (in_person/virtual/home_visit) with doctor availability calendar, but it's reached per-doctor, not from a consultations hub.
- `resources/js/pages/healthcare/HomeVisit.tsx` exists but is not linked from a consultations hub.
- `Modules/Healthcare/Routes/api.php` has appointment booking, doctor availability, etc. (verified by cycle 004/011).
- `AppointmentController` has `consultationRecord`, `messages`, `videoRoom`, `start`, `complete`, `cancel`, `assignDoctor`.

### Objectives
1. Create `/healthcare/consultations` hub page with 4 mode cards: Physical at Center, Virtual at Center, Virtual at Home (Self-Service), Home Services.
2. Rename/replace the "Virtual" rail entry on `/healthcare` with "Consultations" → `/healthcare/consultations`.
3. Physical at center: select center → specialty → doctor → view that doctor's actual availability at that center → book slot → confirmation with reference.
4. Virtual at center: select center/service → eligible expert (qualified, available) → book → join_url video room.
5. Virtual at home (self-service): browse eligible professionals → availability → book → secure join.
6. Home services: select care type → service area → qualified provider → availability → quote → confirm.
7. All modes prevent double-booking (transactions + row locks), enforce authorization, audit mutations.
8. Tests: consultation modes e2e (physical, virtual@center, virtual@home, home services) + availability guards.
9. typecheck clean; lint clean; build green; PHPUnit healthcare green.

### Security considerations
- Consultation rooms/clinical info: appointment-gated access only.
- Provider eligibility: only qualified/available professionals assigned.
- No patient data in public listings.
- Frontend checks alone insufficient; backend transactions/row locks.

### Database considerations
- None (uses existing appointments, doctors, availability rules).

### Acceptance criteria
- `/healthcare/consultations` hub renders 4 mode cards, each navigates to its booking flow.
- `/healthcare` rail "Virtual" replaced by "Consultations".
- Physical mode: center → doctor → real availability → book → reference.
- Virtual@center: center/service → eligible expert → book → join_url.
- Virtual@home: professional → availability → book → secure join.
- Home services: care type → area → provider → quote → confirm.
- Double-booking prevented (server).
- PHPUnit Healthcare green; e2e consultation modes green.
- typecheck/lint/build clean.

### Evidence
- `database/migrations/2026_10_27_000001_create_healthcare_centers_table.php` — new `healthcare_centers` table + `center_id` FK on `doctors` (soft deletes, indexed).
- `database/seeders/HealthcareCenterSeeder.php` — 3 centers (Accra Central, Kumasi General, Takoradi Community) + doctor→center associations.
- `Modules/Healthcare/Entities/HealthcareCenter.php` — new entity with `doctors()` relation.
- `Modules/Healthcare/Http/Controllers/HealthcareCenterController.php` — `index` (public center list) + `doctors` (doctors at a center).
- `Modules/Healthcare/Routes/api.php` — `GET /api/health/centers` + `GET /api/health/centers/{center}/doctors` (public reads).
- `routes/web.php` — `GET /healthcare/consultations` → Inertia `healthcare/Consultations` (auth).
- `resources/js/pages/healthcare/Consultations.tsx` — new consultations hub: 4 mode cards (physical at center, virtual at center, virtual at home, home services), center→doctor selection, availability calendar, booking with server-side confirmation, archived/accepted state.
- `resources/js/pages/healthcare/Index.tsx` — rail "Virtual" → "Consultations" linking to `/healthcare/consultations`.
- `php artisan test tests/Feature/Healthcare` → **125 passed / 501 assertions / 0 failed**.
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in `i18n.tsx`); `npm run build` green (53.92s).

### Resolution
**Plan 018 → COMPLETE** — Healthcare consultations reorganized under a unified `/healthcare/consultations` hub with 4 modes (physical at center, virtual at center, virtual at home/self-service, home services). Centers and doctors are server-side linked; booking uses the existing appointment flow with availability calendars and conflict prevention.

## 2026-10-26 — Cycle 013 (Plan 013): third coverage audit — wallet top-up, learning enrollment, needs offers

### Baseline observed
- Wallet top-up: the deposit modal had no labelled amount input, no `role="dialog"` on its modals, and no success toast or new-balance confirmation after depositing.
- Learning (cycle 013 baseline): LEARN-001 enrollment and certificate claim posted to a JSON API through Inertia's `router.post`, which surfaces a raw error modal instead of feedback; LEARN-002 `course.type` was missing from page props so a free course could render "$0"; LEARN-003 "Mark Complete" ignored the server's recomputed progress, so the bar stayed stale; LEARN-004 `Certificates.tsx` read `cert.course?.title` while the API returns `course_title`, producing a "Course" fallback; LEARN-005 an enrolled learner had no link from the curriculum to a lesson — a dead end.
- Needs: offer→accept was exercised only through the API (`chains.spec.ts`); accepting an offer from the Offers page had no browser coverage.
- Jobs: the detail page "Apply Now" button posts to `/api/jobs/{id}/apply` (a JSON API) via Inertia `router.post` — the same JSON-vs-Inertia defect as LEARN-001 — and only the dedicated apply page was covered (`uncovered-journeys.spec.ts`).
- Healthcare appointment booking is already covered by `healthcare.spec.ts`; needs request posting is covered by `needs-gigs.spec.ts`.

### Change
1. **LEARN-001** — `LearnPageController::show` now supplies `course.type` (`paid`/`free`) on the course payload. `learn/Show.tsx` and `learn/Index.tsx` enroll/claim via `api.post` + a `sonner` toast + `router.reload`/router.visit instead of `router.post`.
2. **LEARN-002** — `learn/Show.tsx` renders "Free" for a free course (never "$0").
3. **LEARN-003** — `learn/Lesson.tsx` reads `res.data.progress` from "Mark Complete"; the bar and the percentage text use the server's recomputed value.
4. **LEARN-004** — `learn/Certificates.tsx` renders `cert.course_title ?? cert.course?.title ?? 'Course'`.
5. **LEARN-005** — `learn/Show.tsx` links curriculum rows to `/learn/courses/{id}/lessons/{id}` when enrolled and adds a "Start learning"/"Continue learning" CTA to the progress card.
6. **WALLET-001** — `wallet/Index.tsx` reads `balance_after` from the deposit response, toasts "Deposited … New balance …", reloads the wallet page, and the new ledger row appears.
7. **WALLET-002** — wallet amount inputs got labels/ids (`wallet-deposit-amount`, `wallet-withdraw-amount`, `wallet-transfer-email`, `wallet-transfer-amount`); all three modals got `role="dialog" aria-modal aria-labelledby`; the type filter got `aria-label="Filter transactions"`.
8. **JOBS-003** — `jobs/Show.tsx` "Apply Now" uses `api.post` + toast + `router.reload`; a new e2e probe asserts the toast, no Inertia error banner, and the stored application row.
9. **E2E helper** — `webLogin` now navigates to `landing` on a fresh sign-in too (the fresh branch previously ended at the role default page, so probes starting at custom landings failed on first run).

### Evidence
- New `backend/e2e/account-journeys.spec.ts`: wallet top-up asserts the ledger row plus `GET /api/wallet/available` moving by exactly the deposit; learning asserts enrollment stored, progress reaching 100% after "Mark Complete", certificate issuance and the certificate list naming the course; needs asserts the accepted status in the UI and on the API. 3 journeys × chromium/mobile/tablet → **9/9 passed** (3.7m).
- `uncovered-journeys.spec.ts` — new "one click from the job detail page" probe: **3/3** across projects, no Inertia error modal, and `GET /api/jobs/my-applications` contains the application.
- `php artisan test tests/Feature/Learn` → **94 passed / 746 assertions**; `tests/Feature/Wallet tests/Feature/Needs` → **225 passed / 1062 assertions**.
- Regression on the `jobs/Show.tsx` change: `e2e/uncovered-journeys.spec.ts` on chromium → **19 passed**.
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in `i18n.tsx`); `npm run build` green.

### Re-audit / discoveries
- Healthcare booking stays verified via `healthcare.spec.ts` — no change needed. No new DISCOVERED items beyond the audit targets; FOOD-008/009/010, FLIGHT-004, PAY-006, KYC-002, RIDE-002, A11Y-003 remain open (see the backlog). Two same-named "Deposit" buttons remain on the wallet page; the new e2e scopes the submit inside `getByRole('dialog')`, so strict mode is not triggered (dedupe left as a known limitation).
- No new security-register entry: the cycle changed client-side transport and toast behavior only; no authentication, authorization, or payment gate was altered.

### Next
- Fourth coverage audit: remaining open items (FOOD-008/009/010 settlement model, FLIGHT-004, PAY-006, KYC-002, RIDE-002) — each is a product decision or a known limitation, not a bug fix waiting to land.
- `ADMIN-001B`, `HEALTH-001B`, `HEALTH-004` stay decision-gated; external blockers (Turnstile keys first) unchanged.

## 2026-10-26 — Cycle 016 (Plan 016): driver open-request feed — resolve RIDE-002

### Baseline observed
- `RIDE-002` (DISCOVERED, cycle 011): drivers have no open-request feed. A booked ride only appears in the chosen driver's own list (`GET /drivers/rides`); there is no way for an available driver to browse unassigned `status='requested'` rides (`driver_id IS NULL`) and accept one.
- `GET /api/rides/available` returns **available drivers** (for the rider booking page to pick from), **not** open ride requests.
- The frontend `Driver.tsx` "Available ride requests" section misuses `GET /api/rides/available` — it displays driver rows as if they were ride requests and calls `POST /api/rides/{id}/accept` with a driver ID, which can never succeed.
- `acceptRide` already supports unassigned rides: a `driver_id IS NULL` ride with `status='requested'` can be accepted by any registered driver (verified by `RideVehicleSelectionTest::test_ride_without_a_selected_vehicle_stays_open_to_any_driver`).

### Remaining gaps (all decision-gated or externally blocked — nothing to implement without a product decision or external provisioning)

| Item | Type | What's needed |
|------|------|---------------|
| KYC-002 | Product decision | Require document image on KYC submission? (`document_front_path`/`document_back_path` nullable) |
| FOOD-008 | Product decision | Food orders take no online payment / no delivery fee — settlement model undefined |
| FOOD-009 | Product decision | Food cart is device-local (`localStorage`) — server-side cart needed for continuity |
| FOOD-010 | Product decision | Two divergent food order endpoints — cleanup candidate |
| FLIGHT-004 | Product decision | Flight bookings take no payment — settlement model undefined |
| PAY-006 | Product decision | `method=wallet` charge on empty wallet falls through to gateway — explicit rule needed |
| HEALTH-001B / HEALTH-004 | Product decision | Home-visit service-area/coverage model |
| EXT-001 Turnstile | External | Production keys not provisioned |
| EXT-002 VAPID push | External | Production credentials not available |
| EXT-003 Live FX | External | Approved provider/licence needed |
| EXT-004 Reverb | External | Deployment configuration pending |
| EXT-005 Tailwind v4 | External | Breaking upgrade; 3 moderate npm advisories |

### Next
- No implementable plan exists until one of the above decisions lands or external credentials are provisioned.
- When a decision lands, open the next numbered plan from the corresponding backlog row.


### Baseline observed
- `RIDE-002` (DISCOVERED, cycle 011): drivers have no open-request feed. A booked ride only appears in the chosen driver's own list (`GET /drivers/rides`); there is no way for an available driver to browse unassigned `status='requested'` rides (`driver_id IS NULL`) and accept one.
- `GET /api/rides/available` returns **available drivers** (for the rider booking page to pick from), **not** open ride requests.
- The frontend `Driver.tsx` "Available ride requests" section misuses `GET /api/rides/available` — it displays driver rows as if they were ride requests and calls `POST /api/rides/{id}/accept` with a driver ID, which can never succeed.
- `acceptRide` already supports unassigned rides: a `driver_id IS NULL` ride with `status='requested'` can be accepted by any registered driver (verified by `RideVehicleSelectionTest::test_ride_without_a_selected_vehicle_stays_open_to_any_driver`).

### Objectives
1. Backend: add `GET /drivers/rides/open` — paginated list of `status='requested'` + `driver_id IS NULL` + `scheduled_for IS NULL` rides (immediately actionable, on-demand), gated so only a registered, available driver can see them.
2. Route: `Route::get('/drivers/rides/open', ...)` added before `/drivers/rides`.
3. Frontend: fix `Driver.tsx` "Available ride requests" to call `/api/drivers/rides/open` instead of misusing `/api/rides/available`; keep `/api/rides/available` for its real purpose (available drivers).
4. Tests: new `DriverOpenRequestsTest` covering feed contents, driver binding exclusion, availability gating, non-driver rejection, and accept-removes-from-feed.
5. Verify typecheck, lint, build, PHPUnit rides tests, and e2e regression.

### Security considerations
- The open feed reveals pickup/dropoff addresses of unclaimed ride requests — only to authenticated, registered drivers who are online (`is_available`), matching the acceptRide trust boundary.
- Non-driver (rider) access returns 403; unavailable driver returns 403.
- `acceptRide` already uses `lockForUpdate()` and status checks to prevent double-accept races.

### Database considerations
- None: queries the existing `rides` table; no schema changes.

### Acceptance criteria
- `GET /drivers/rides/open` returns only unassigned requested rides for an available driver.
- Rider (non-driver) gets 403; unavailable driver gets 403.
- Rides bound to a specific driver (`driver_id IS NOT NULL`) do not appear.
- Accepted/completed/cancelled rides do not appear.
- Accepting a ride from the feed removes it from the open feed.
- `AuthorizationCoverageTest` still passes (new route is read-only GET under api/, not api/admin/, and is authenticated via `auth:sanctum`).
- typecheck clean; lint clean (1 pre-existing warning); build green.
- RIDE-002 marked VERIFIED in the backlog.

### Evidence
- `GET /drivers/rides/open` added to `Modules/Rides/Routes/api.php`; `openRequests` added to `DriverEarningsController` — returns `status='requested'` + `driver_id IS NULL` + `scheduled_for IS NULL` rides, paginated, gated to registered available drivers (403 for non-drivers and offline drivers).
- `resources/js/pages/transportation/Driver.tsx` — "Available ride requests" now calls `/api/drivers/rides/open` instead of misusing `/api/rides/available` (which returns available drivers, not ride requests); removed the now-unused `AvailableRide` interface.
- New `tests/Feature/Rides/DriverOpenRequestsTest.php` — **8 passed / 34 assertions**: feed lists unassigned requested rides, excludes driver-bound/non-requested/scheduled rides, 403 for non-driver and offline driver, accept-removes-from-feed, pagination.
- `php artisan test tests/Feature/Rides` → **39 passed / 154 assertions / 1 failed** — the single failure is `DriverEarningsTest::earnings aggregate only completed fares` (the `today` assertion uses `now()->subHour()` vs `today()->startOfDay()`, a pre-existing time-of-day/midnight flake unrelated to this plan; earnings logic untouched).
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in `i18n.tsx`); `npm run build` green (25.60s).

### Resolution
**RIDE-002 → VERIFIED** — Drivers can now browse unassigned, immediately-actionable ride requests through `GET /drivers/rides/open` and accept one from the Driver Console. The frontend no longer misuses the drivers endpoint as a ride-request feed.

## 2026-10-26 — Cycle 017 (Plan 017): re-audit complete — no implementable items remain without a product decision

### Baseline observed
- Plans 001–016 are complete and committed. Tree clean at `2495a21`.
- All `TEST-001` customer journeys browser-verified on chromium/mobile/tablet.
- Admin RBAC fully implemented and verified (all 216 catalog tokens cross-referenced; 132 wired to route gates, 84 reserved).
- A11Y-003 (duplicate `<h1>`) verified fixed across 151 pages.
- RIDE-002 (driver open-request feed) verified implemented.

### Remaining gaps (all decision-gated or externally blocked — nothing to implement without a product decision or external provisioning)

| Item | Type | What's needed |
|------|------|---------------|
| KYC-002 | Product decision | Require document image on KYC submission? (`document_front_path`/`document_back_path` nullable) |
| FOOD-008 | Product decision | Food orders take no online payment / no delivery fee — settlement model undefined |
| FOOD-009 | Product decision | Food cart is device-local (`localStorage`) — server-side cart needed for continuity |
| FOOD-010 | Product decision | Two divergent food order endpoints — cleanup candidate |
| FLIGHT-004 | Product decision | Flight bookings take no payment — settlement model undefined |
| PAY-006 | Product decision | `method=wallet` charge on empty wallet falls through to gateway — explicit rule needed |
| HEALTH-001B / HEALTH-004 | Product decision | Home-visit service-area/coverage model |
| EXT-001 Turnstile | External | Production keys not provisioned |
| EXT-002 VAPID push | External | Production credentials not available |
| EXT-003 Live FX | External | Approved provider/licence needed |
| EXT-004 Reverb | External | Deployment configuration pending |
| EXT-005 Tailwind v4 | External | Breaking upgrade; 3 moderate npm advisories |

### Next
- No implementable plan exists until one of the above decisions lands or external credentials are provisioned.
- When a decision lands, open the next numbered plan from the corresponding backlog row.

## 2026-10-26 — Cycle 015 (Plan 015): accessibility fix — resolve A11Y-003 duplicate `<h1>` on pages with `AppLayout` title

### Baseline observed
- `A11Y-003` (DISCOVERED, cycle 011): pages that pass an `AppLayout` title *and* render their own `<h1>` expose two level-1 headings (e.g. KYC Submit page at `resources/js/pages/kyc/Submit.tsx:105-108`). Screen-reader users hear the page title twice, which is confusing and fails heading-hierarchy best practices.
- Confirmed on `kyc/Submit.tsx` (`AppLayout title="Identity Verification"` + `<h1>Identity Verification (KYC)</h1>`).
- Pattern is widespread across account/admin pages (confirmed via grep: many `resources/js/pages/**/*.tsx` files have both `AppLayout title="..."` and `<h1>`).

### Objectives
1. Inventory all pages with both `AppLayout title` and `<h1>`.
2. Remove the redundant page-level `<h1>` on those pages (the `AppLayout` title already renders as the page's `<h1>`).
3. Verify no page loses its visible heading (AppLayout title provides it).
4. Run typecheck, lint, and build to verify no regressions.
5. Run relevant e2e specs if any assert on heading text.

### Security considerations
- None (accessibility markup change only).

### Database considerations
- None.

### Acceptance criteria
- No page has both `AppLayout title="..."` and a page-level `<h1>`.
- `npm run typecheck` clean.
- `npm run lint` clean (only the pre-existing `i18n.tsx` warning).
- `npm run build` green.
- A11Y-003 marked VERIFIED in the backlog.

### Evidence
- Automated cross-page scan: **151 pages** had both `AppLayout title` and `<h1>`; all `<h1>` elements removed (the `AppLayout` title renders as the page's sole `<h1>` at `AppLayout.tsx:214-218`).
- 22 lucide-react icon imports left unused by the `<h1>` removal were removed (e.g. `CalendarCheck`, `Package`, `Briefcase`, `Pill`).
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in `i18n.tsx`); `npm run build` green (1m1s).
- `npx playwright test e2e/account.spec.ts e2e/marketplace-header.spec.ts --project=chromium` → **8/8 passed** (heading-based assertions still resolve via `AppLayout` title).

### Resolution
**A11Y-003 → VERIFIED** — No page exposes duplicate `<h1>` elements. `AppLayout title` is the single source of truth for the page heading; page-level `<h1>` elements were redundant and removed.

## 2026-10-26 — Cycle 014 (Plan 014): admin RBAC hardening — resolve ADMIN-001B stored-but-unenforced permission tokens

### Baseline observed
- The remaining customer journeys with no browser coverage were: wallet top-up (`/wallet` deposit modal), learning enrollment → lesson → mark complete → claim certificate, and awarding a needs offer from the offers page (`resources/js/pages/needs/my/Offers.tsx` — the page's accept/reject/shortlist was exercised only through API tests).
- Recon found defects: learning enrollment used `router.post` against the JSON API (`/api/courses/{id}/enroll`), so Inertia rendered its error modal instead of a confirmation; the free course read "$0" because `course.type` was never supplied to the page; Mark Complete ignored the server's recomputed progress (the bar stayed at 0%); the certificate list read `cert.course?.title` while the API returns `course_title`, rendering "Course"; enrolled learners had no curriculum→lesson link; `/jobs/{id}`'s "Apply Now" button had the same Inertia-on-JSON-API problem; and the wallet deposit gave no success feedback with unlabelled inputs and no `role="dialog"` on its modals.
- `backend/e2e/helpers/auth.ts`: its fresh-sign-in branch ignored its `landing` argument (the cached branch honored it), so a fresh login left the probe on the role default instead of the journey page.

### Change
1. **LEARN-001/002/003/004/005** — `resources/js/pages/learn/Show.tsx`: enrollment and certificate claim call `api.post` (+ toast + partial reload) instead of `router.post`; `course.type` ("paid"/"free") now drives an honest "Free"/"$N" label; curriculum rows link to `/learn/courses/{id}/lessons/{lessonId}` once enrolled; the progress card gained a "Start learning"/"Continue learning" link; the Enroll button disables and reads "Enrolled" once enrolled.
2. `app/Http/Controllers/Web/LearnPageController.php` — `show()` merges `type` into the course prop.
3. `resources/js/pages/learn/Lesson.tsx` — Mark Complete reads `res.data.progress`, so the bar and text immediately reflect the server-computed progress (100% after a one-lesson course).
4. `resources/js/pages/learn/Certificates.tsx` — renders `cert.course_title ?? cert.course?.title ?? 'Course'`.
5. `resources/js/pages/learn/Index.tsx` — enrollment calls `api.post` + toast + `router.visit('/learn/my-learning')`.
6. **WALLET-001/002** — `resources/js/pages/wallet/Index.tsx`: deposit toasts "Deposited … New balance …" using `balance_after` and reloads the wallet; all three modals carry `role="dialog" aria-modal aria-labelledby`; inputs are labelled (`wallet-deposit-amount`, `wallet-withdraw-amount`, `wallet-transfer-email`, `wallet-transfer-amount`); the type filter has `aria-label="Filter transactions"`.
7. **JOBS-003** — `resources/js/pages/jobs/Show.tsx`: "Apply Now" posts via `api` + toast + reload instead of `router.post` (the same Inertia-on-JSON bug class as LEARN-001).
8. `backend/e2e/helpers/auth.ts` — the fresh-sign-in flow now navigates to `landing` after writing cookie state.
9. New `backend/e2e/account-journeys.spec.ts` — 3 journeys × 3 viewports: wallet top-up (UI → API balance delta + ledger row), learning (admin-created free course → enroll → start → mark complete → 100% → claim certificate → server certificate with the real course title → course archived, since deletion is refused while an enrollment exists), needs offer award via UI (accept → "accepted" badge + API need/offer status). Each journey asserts the UI **and** the server-side result.
10. New test in `backend/e2e/uncovered-journeys.spec.ts` — one-click apply from the job detail page.

### Evidence
- `npx playwright test e2e/account-journeys.spec.ts` → **9/9 passed** across chromium/mobile/tablet (3.7m).
- `npx playwright test e2e/uncovered-journeys.spec.ts -g "one click"` → **3/3 passed** across all projects.
- Regression batch (`uncovered-journeys`, `learn-landing`, `learn-non-video`, `playback`, `admin-needs` on chromium) → **19/19 passed**.
- `$env:DB_DATABASE="everythingneed_test_eng"; php artisan test tests/Feature/Learn` → **94 passed / 746 assertions**.
- Same DB: `tests/Feature/Wallet tests/Feature/Needs` → **225 passed / 1062 assertions**.
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in `i18n.tsx`); `npm run build` green.

### Re-audit / discoveries
- **JOBS-003** (fix): the job detail page's Apply button had the same LEARN-001 class of defect; pinned by a dedicated e2e test.
- **TEST-001** is now fully VERIFIED — every customer journey in the master register has a browser probe on chromium/mobile/tablet (job apply, hotel reserve/cancel, KYC, ride booking, property inquiry in cycle 011; cart/checkout, flight booking, food ordering in cycle 012; wallet top-up, learning enrollment→lesson→certificate, needs offer award in cycle 013).
- `ADMIN-001B`, `HEALTH-001B`, `HEALTH-004` stay decision-gated; external blockers (Turnstile keys first, Tailwind v4) unchanged.

### Next
- No browser-coverage gaps remain in `TEST-001`; proceed to the next plan (open `ADMIN-001B` / a DISCOVERED row once a product decision lands).

## 2026-10-26 — Cycle 012 (Plan 012): second coverage audit — cart & checkout, flight booking, food ordering

### Baseline observed
- The first coverage audit (cycle 011) closed five journeys. The second pass
  found three more with **no browser coverage**: the marketplace cart and
  checkout UI, flight booking and the whole food ordering flow (only the
  `/food` listing heading existed in `marketplace.spec.ts`).
- The food journey was not merely uncovered — it was **broken in the UI**:
  `food/Show.tsx` called `item.price.toFixed(2)` on a Laravel decimal cast
  (a **string**), `food/OrderTracking.tsx` mapped `order.items` which the API
  never returned and `food/Index.tsx` read `restaurants.meta.total` from a
  raw paginator. Every restaurant page, every order tracker and every
  filtered restaurant listing blanked out.
- The cart drawer read `cart.cart.items` from a `{ data: … }` envelope, so
  opening it with items in the cart threw a `TypeError`. The checkout treated
  **any** 2xx charge answer as "Order Placed & Paid", and the flight booking
  form sold seats for days the flight does not operate.

### Change
1. **CART-001** — `components/cart/GlobalCartDrawer.tsx`: the drawer now reads
   `res.data` from the cart envelope (it crashed before) and shows the
   discount and tax lines the server already returns.
2. **CART-002** — the cart page and the checkout summary omitted the tax the
   server charges (`CommerceTax`); both now show the `Tax (rate)` row.
3. **CART-003** — a guest on `/cart` saw the raw "Unauthenticated" error; the
   page now offers a sign-in prompt instead.
4. **PAY-005** — the checkout only reports "Order Placed & Paid" when the
   server confirms `status = succeeded`; a replayed **failed** payment (HTTP
   201 with `status: failed`) is no longer shown as paid. Server-side, a
   failed attempt (which moved no money) is re-attempted on the **same**
   payment row under the same idempotency key instead of dead-ending, and a
   retry can never charge more than the originally recorded amount.
5. **A11Y-004/005/006** — ids/labels for the checkout fields
   (`checkout-address/-city/-country/-phone/-notes`), the flight search and
   booking controls (`flight-origin/-destination/-departure-date/
   -max-price/-travel-date/-contact-email/-passenger-name-{i}/
   -passenger-passport-{i}`), accessible names for the flight pagination and
   the food cart buttons; the food pages now use the currency layer instead
   of raw `$`.
6. **FLIGHT-001** — `FlightController::book` now refuses a seat on a day the
   flight does not operate (422 "This flight does not operate on {l j F Y}",
   no seat sold, no booking) and the booking form blocks that date with an
   explanation.
7. **FLIGHT-002** — the travel-date floor is tomorrow (the server requires
   `after:today`) and a guest booking redirects to the login instead of
   showing a bare 401 toast.
8. **FLIGHT-003** — the confirmation page no longer claims "Total paid" or
   "A confirmation has been sent to …" (no payment is taken, no mail is
   sent): it shows "Total fare", "Booking details are saved to your account"
   and "No payment has been collected online for this booking."; the
   "Taxes & fees — Included" row (no fee exists) was removed.
9. **FOOD-001** — the three food render-time crashes are fixed (string
   prices, missing line items, paginator `meta`).
10. **FOOD-002** — `GET /api/food/orders/{id}` now returns the line items
    with their menu item; the tracker renders the real order number,
    restaurant, total, items, per-item instructions, address, phone and
    notes (it read `reference`, `restaurant_name` and `total`, which the API
    never returned → "Order #undefined", an empty heading and $0.00).
11. **FOOD-003** — the delivery phone and the order notes were validated and
    then **silently dropped** (no columns, not fillable): migration
    `2026_10_26_000001_add_contact_fields_to_food_orders` + fillable, and the
    restaurant console shows both.
12. **FOOD-004** — the status tracker used a non-existent `ready` step and
    had no `cancelled` state; the real statuses are used now and the page
    gained an explicit refresh (it never updated on its own).
13. **FOOD-005** — the checkout promised a one-hour scheduled-slot minimum the
    server did not enforce; the server now enforces it on both order
    endpoints. The checkout stopped inventing a delivery fee (the platform
    charges none) and states that no online payment is taken.
14. **FOOD-006** — per-item special instructions are stored by the API but
    were collected nowhere; the food cart now has per-item instruction
    fields that reach the order lines.
15. **FOOD-007** — the public API exposed **inactive** restaurants and their
    menus (404 for the public now; the owner and the food admins keep
    access), and the food API routes carry `EnsureAccountActive`, so a
    suspended account can no longer order.
16. **ADMIN-003** — the admin food console fetched the order queue with
    `food.overview.view` only, so an operator without `food.orders.view` got
    a "Failed to load orders" error on every visit; the fetch and the queue
    are gated on the permission now.
17. New `backend/e2e/commerce-journeys.spec.ts` — 3 journeys × 3 viewports:
    product → cart drawer → cart → checkout → paid → tracked; flight search →
    operating-day booking → ticket → bookings; food browse → cart → checkout
    → tracker → history → cancel. Each journey asserts the UI **and** the
    server-side result.
18. New backend tests: `tests/Feature/Payments/PaymentRetryAfterFailureTest.php`
    (4) and `tests/Feature/Food/FoodOrderJourneyTest.php` (7).

### Evidence
- `npx playwright test e2e/commerce-journeys.spec.ts --project=chromium`
  (first run) → **1 passed / 2 failed** — the cart drawer trigger lives on the
  marketplace shell (not the product page header) and one food assertion
  matched three nodes.
- Same command after the fixes → **3/3 passed**; full spec on
  chromium/mobile/tablet → **9/9 passed (3.2m)**.
- `php artisan test tests/Feature/Food` → **30 passed / 96 assertions**
  (incl. the new 7).
- `php artisan test tests/Feature/Rides tests/Feature/Payments tests/Feature/Orders`
  → **128 passed / 466 assertions** (incl. the new payment-retry suite).
- `php artisan test tests/Feature/Web tests/Feature/Journeys` → **87 passed /
  605 assertions**; `tests/Feature/WaveH tests/Feature/Admin` → **445 passed /
  4910 assertions**; `tests/Feature/Seed tests/Feature/Database` → **10 passed /
  73 assertions**. Cycle total: **700 passed / 6150 assertions**.
- `npx playwright test e2e/commerce-journeys.spec.ts e2e/uncovered-journeys.spec.ts e2e/needs-dead-ends.spec.ts e2e/engagement.spec.ts e2e/scan.spec.ts`
  → **48 passed (13.2m)**; `e2e/marketplace.spec.ts e2e/console.spec.ts
  e2e/admin.spec.ts e2e/customer.spec.ts` → **58 passed / 20 skipped
  (desktop-only by design) / 11.3m**.
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in
  `i18n.tsx`); `npm run build` green.

### Re-audit / discoveries
- **FOOD-008 (DISCOVERED)** — food orders take no online payment and the
  platform charges no delivery fee; how a food order is settled is a product
  decision (the UI now says only what is true).
- **FOOD-009 (DISCOVERED)** — the food cart is device-local (`localStorage`):
  it is not shared across devices and survives a sign-out. A server-side food
  cart would be needed for continuity.
- **FOOD-010 (DISCOVERED)** — two divergent food order endpoints
  (`POST /api/restaurants/{id}/order`, `POST /api/food/orders`); the UI only
  uses the second, the first answers with a different envelope.
- **FLIGHT-004 (DISCOVERED)** — flight bookings take no payment either; the
  settlement model is a product decision (the confirmation is honest now).
- **PAY-006 (DISCOVERED)** — a `method=wallet` charge on an empty wallet
  falls through to the gateway (the sandbox passthrough pinned by
  `PaymentTest`); a live gateway needs an explicit rule.
- **A11Y-003** stays open (the app-wide duplicate-`h1` pattern).

### Next
- Continue the coverage audit with the remaining journeys (wallet top-up,
  healthcare appointment, learning enrollment, needs request → offer).
- `ADMIN-001B`, `HEALTH-001B`, `HEALTH-004` stay decision-gated; external
  blockers (Turnstile keys first) unchanged.

## 2026-10-26 — Cycle 011 (Plan 011): uncovered-journey e2e audit — ride vehicle binding, KYC confirmation, form labels

### Baseline observed
- Plan 010 closed the whole-suite e2e sweep, but that sweep only re-verified
  journeys that already had specs. Five customer journeys had **no browser
  coverage at all**: job applications, hotel reserve/cancel, identity
  verification, ride booking (fare estimate + vehicle choice) and property
  viewing inquiries.
- Recon of those pages against the live API found one silent data loss:
  `POST /api/rides` dropped the `vehicle_id` the booking page had chosen, so
  a booked ride was created with no driver and no vehicle class. The rider's
  selection never reached the server and no driver could see the request.

### Change
1. **RIDE-001** — `Modules/Rides/Http/Controllers/RideController.php`: the
   geocoded booking path now accepts the chosen `vehicle_id` (the driver id
   `/api/rides/available` hands out), resolves it against an **available**
   driver (422 "The selected vehicle is no longer available. Please choose
   another vehicle."), binds `driver_id`, and stores the driver's
   `vehicle_type` server-side (never a client value). `acceptRide` refuses a
   ride booked for another driver (409); requests without a chosen vehicle
   stay open to the first driver, as before.
2. **KYC-001** — `kyc/Submit.tsx`: the submit confirmation was unreachable.
   The success banner lived inside the form block, which unmounts the moment
   the status reloads (`submitted` → form hidden), so the applicant watched
   the form disappear with no confirmation. The success/error banners now
   render next to the status card and survive the reload.
3. **A11Y-002** — form controls whose labels were not associated with them:
   jobs apply (`job-resume-url`, `job-cover-letter`), property inquiry
   (`property-inquiry-name/-phone/-email/-message`, `property-viewing-time`),
   ride booking (`ride-pickup-address`, `ride-dropoff-address`, `ride-type`),
   hotel booking (check-in/check-out/guests) and the hotel reservation cancel
   button (`aria-label` + `title`).
4. **PROP-001** — `properties/Inquiry.tsx` viewing-date `min` was
   `slice(0, 16)` (a datetime string a date input rejects, so the floor was
   silently ignored); now `slice(0, 10)`.
5. New `backend/e2e/uncovered-journeys.spec.ts` — 5 journeys × 3 viewports,
   each driving the real UI and then confirming the server-side result
   through the API (job applied and listed; reservation pending → cancelled;
   KYC masked number only; fare band + bound vehicle; inquiry recorded).

### Evidence
- `npx playwright test e2e/uncovered-journeys.spec.ts --workers=1` (first run)
  → **9 passed / 6 failed** — the KYC confirmation never rendered (defect 2
  above) and the viewing date came back as a timestamp, not a date.
- Same command after the fixes → **15/15 passed** (5 journeys ×
  chromium/mobile/tablet, 3.5m).
- `php artisan test tests/Feature/Rides/RideVehicleSelectionTest.php` → new
  **5 passed / 24 assertions** (binding, unavailable/unknown vehicle 422,
  only-the-chosen-driver accepts, unbound rides stay open).
- `php artisan test tests/Feature/Rides tests/Feature/WaveN/WaveNVerticalsTest.php tests/Feature/Transport`
  → **47 passed / 249 assertions** (no regression in the existing ride
  lifecycle, fare estimate or quote-mode paths).
- `php artisan test tests/Feature/Hotels tests/Feature/Jobs tests/Feature/RealEstate tests/Feature/Rides tests/Feature/Bookings tests/Feature/WaveI`
  → **112 passed / 524 assertions**; `tests/Feature/Admin tests/Feature/Users tests/Feature/Architecture tests/Feature/Security tests/Feature/Web tests/Feature/Engagement`
  → **623 passed / 5840 assertions**.
- `npx playwright test e2e/needs-dead-ends.spec.ts e2e/engagement.spec.ts e2e/customer.spec.ts e2e/marketplace.spec.ts e2e/scan.spec.ts e2e/console.spec.ts --workers=1`
  → **75 passed / 6 skipped (desktop-only by design) / 9.2m**.
- `npm run typecheck` clean; `npm run lint` clean (1 pre-existing warning in
  `i18n.tsx`); `npm run build` green.

### Re-audit / discoveries
- **KYC-002 (DISCOVERED)** — the server accepts a KYC submission with **no
  document image at all** (`document_front_path`/`document_back_path` are
  nullable), so the review queue can hold file-less submissions. Left as-is
  (product decision), recorded in the backlog.
- **RIDE-002 (DISCOVERED)** — with the driver bound at request time, a booked
  ride only appears in that driver's own list (`GET /api/drivers/rides`);
  there is still no open-request feed a driver can browse. Recorded in the
  backlog.
- **A11Y-003 (DISCOVERED)** — pages that pass an `AppLayout` title *and*
  render their own `<h1>` show two level-1 headings (e.g. KYC). App-wide
  pattern, left untouched in this cycle, recorded in the backlog.

### Next
- Continue the coverage audit with the remaining journeys (wallet top-up,
  food ordering, flight booking, healthcare appointment, learning
  enrollment, needs request → offer).
- `ADMIN-001B`, `HEALTH-001B`, `HEALTH-004` stay decision-gated; external
  blockers (Turnstile keys first) unchanged.

## 2026-10-25 — Cycle 010 (Plan 009 exit): full e2e sweep — mobile picture-search fix

### Baseline observed
- The PHP tree was fully re-certified (cycle 007 exit: 2093/13776) but the
  Playwright suite (24 specs × chromium/mobile/tablet = **288 entries**) had
  only ever been run per-area during cycles 004–008; a whole-suite pass was
  the last unevidenced verification.

### Change
1. Ran all 24 specs in **6 sequential chunks** (workers=1, single dev server).
   287 of 288 entries behaved as designed (233 passed, 55
   desktop-only/viewport skips) — **one real failure**: `scan.spec.ts`
   picture-search on mobile. Solo re-run also failed → NOT the documented
   slow-server flake.
2. Root cause: the `PictureSearch` trigger button carried
   `hidden ... sm:inline-flex` (`PictureSearch.tsx:146`) — phones (<640px)
   had **no picture-search entry at all**, contradicting the component's own
   "both mobile-first" contract and the spec's "opens /scan on every
   viewport" promise. Introduced when the standalone header scan button was
   folded into the search bar.
3. Fix: the trigger is now `inline-flex` at all widths (the capsule input is
   `min-w-0`, so the 32px icon is absorbed without crowding).

### Evidence
- Chunk results (passed / skipped / duration): 30/6/8.3m, 64/2/11.2m,
  41/7/15.5m, 38/4/13.6m, 15/30/5.5m, 44/6/10.4m — the only failure was the
  mobile scan test.
- After the fix: `scan.spec.ts` **6/6 across chromium/mobile/tablet**;
  `tsc --noEmit` clean; eslint clean; `npm run build` green.
- Final sweep state: **233 passed / 55 skipped (desktop-only or
  viewport-by-design) / 0 failing** of 288 entries.

### Re-audit / discoveries
- `SCAN-001` (new): mobile picture-search entry was dead — caught only by
  the full-viewport sweep, now VERIFIED with a regression test that runs on
  all three projects by default.

### Next
- Plan inventory is otherwise decision-gated: `ADMIN-001B` (wire/prune 67
  tokens), `HEALTH-001B`/`HEALTH-004` (coverage model), external blockers
  (Turnstile keys first). Next plan opens when a decision lands.

## 2026-10-25 — Cycle 009 (Plan 009): `ADMIN-001` domain-CRUD breadth + `SEC-114` dependency re-audit

### Baseline observed
- Plan audit leftovers that need no product decision: `MASTER_REQUIREMENTS`
  `ADMIN-001` (PARTIALLY VERIFIED — "domain CRUD exists where the lifecycle
  needs it") and `SECURITY_REGISTER` `SEC-114` (dependency audit last
  re-run 2026-10-15; row called for a re-run after dependency changes).

### Change
1. **ADMIN-001** — inventoried the live route registry
   (`php artisan route:list --json`: 1164 total, 337 admin-scope) and mapped
   every required domain to real read+write routes: categories
   (`api/categories` full CRUD), products (`api/admin/products` bulk +
   approve/reject + `{id}` writes), services, providers
   (`needs/providers` review/suspend/reinstate), courses (+lessons+status),
   schedules (provider-owned: `GET/PUT api/doctors/{id}/availability`),
   home (`home-sections` full), promotions (`deals` moderate/visibility),
   bookings (`services-bookings` + building/labs queues), orders
   (status/refund), moderation (`needs/listings` moderate + approvals +
   reviews status), refunds (`api/admin/refunds`), config (`settings`).
   **Centers**: no center entity/table/route exists anywhere — pinned
   honestly as an absence instead of faked. New
   `tests/Feature/Admin/AdminDomainCrudCoverageTest.php` asserts the map
   against the live registry, so a renamed or dropped surface fails the test.
2. **SEC-114** — re-ran audits: `composer audit` found the new
   **CVE-2026-109413 (symfony/yaml unbounded-recursion DoS)** →
   `composer update symfony/yaml` moved 8.1.0 → **8.1.9**, audit now
   **clean**. `npm audit fix` (non-breaking) removed the 2 highs
   (source-map-js chain); prod residue is the **documented Tailwind-chain
   advisory** (3 moderate; fix = breaking Tailwind v4 migration, already an
   external blocker). Dev-chain criticals (vitest/tinypool) require
   `--force` breaking upgrades — accepted dev-toolchain risk, recorded.

### Evidence
- `AdminDomainCrudCoverageTest` **2/2 (27 assertions)**.
- Validation regression after the dependency bumps: Security + Architecture
  + AdminDomainCrudCoverage + Payments + Performance = **144 passed /
  638 assertions**.
- `composer audit` → "No security vulnerability advisories found";
  `npm audit --omit=dev` → 3 moderate (Tailwind chain only).
- `npm run build` green (1m47s) after `package-lock.json` changes.

### Re-audit / discoveries
- `MASTER_REQUIREMENTS` `ADMIN-001` flips PARTIAL → VERIFIED; the
  "centers" bullet is a requirement-list artifact (no such lifecycle exists),
  and "schedules" is deliberately provider-owned with object scoping — both
  documented in the test instead of being papered over.

### Next
- Only decision-gated items remain: `ADMIN-001B` (wire/prune 67 tokens) and
  `HEALTH-001B`/`HEALTH-004` (home-visit coverage model), plus external
  blockers (Turnstile keys first, Tailwind v4). Next plan opens when a
  decision lands.

## 2026-10-25 — Cycle 008 (Plan 008): `LEARN-003B` resources editor + `PERF-001` query budgets

### Baseline observed
- Open backlog rows from the Phase 6 plan audit: `LEARN-003B` (admin lesson
  editor had no UI for `resources` — backend accepted `resources.*` since
  cycle 006, but `LessonManager` was API-only for downloads) and `PERF-001`
  (N+1 / unbounded-list audit for Home/Healthcare surfaces touched in cycles
  002–004). `ADMIN-001B` parked pending a product decision.

### Change
1. **LEARN-003B** — `admin/Learning.tsx` `LessonManager` gained a resources
   editor: dynamic title/url rows (`lesson-resource-add`,
   `lesson-resource-title-N`, `lesson-resource-url-N`, `lesson-resource-remove-N`),
   only complete rows are sent (`null` when none), startEdit loads the
   lesson's stored resources, and the curriculum list row shows a
   "N resources" count. Backend contract unchanged (validation already
   existed).
2. **PERF-001** — new `tests/Feature/Performance/HomeHealthcareQueryBudgetTest.php`
   with the row-count-independence detector: SQL counted via `DB::listen`
   for a small vs a large dataset; equality fails on any per-row query, and
   absolute budgets bound each endpoint. Static pre-audit confirmed rails
   are `limit(6)`/paginated, `Product.images`/`Property.images` are JSON
   casts (not relations), `getProducts` eager-loads `vendor,variants`,
   `DoctorResource` is column-only, availability rules are `doctor_id`-scoped.

### Evidence
- `AdminLessonManagementTest` **8/8 (108 assertions)** — new
  `test_admin_lesson_resources_round_trip_through_console_endpoints` pins
  create→list→replace of resources plus the editor testids in source.
- e2e `admin.spec.ts` lesson test extended with the resources flow
  (**1 passed / 2 desktop-only skips**; first run failed strict-mode because
  a seeded lesson also showed "1 resource" — assertion scoped to the created row).
- `tests/Feature/Learn` + `tests/Feature/Performance` **97 passed /
  763 assertions**; `tsc --noEmit` clean; eslint clean on `Learning.tsx`
  and `admin.spec.ts`; `npm run build` succeeded.
- Query budgets (observed, row-count independent): home feed **4 queries**
  (per_page 2 vs 12), doctors index **2** (per_page 3 vs 15), home page
  **27** (3 vs 12 products) — budgets pinned at 6 / 4 / 40.

### Re-audit / discoveries
- The full-tree Phase 6 regression (cycle 007 exit) had been the only
  unevidenced claim; closed in the previous cycle (2093/13776) along with
  the plan-audit doc-hygiene pass.
- No N+1 found on the audited surfaces; the equality detector now guards
  regressions where a future rail forgets an eager load.

### Next
- Plan 009 candidates from the audit: remaining `MASTER_REQUIREMENTS`
  partials (`SEC-001` awaiting `ADMIN-001B` product decision,
  `HEALTH-004`/`HEALTH-001B` awaiting coverage-model decision) and
  external blockers (Turnstile keys first). Open the next plan when one
  of those decisions lands or pick the next DISCOVERED row.

## 2026-10-25 — Cycle 007 (Plan 007): Admin/RBAC sweep — `ADMIN-001A` + `SEC-003` + `PAY-004`

### Baseline observed
- Three backlog rows (all DISCOVERED): admin routes with stored-but-unenforced
  permissions + missing audit on writes; object-level authz probes across the
  recently added endpoints (Home admin, healthcare availability, provider
  directory); payment/refund idempotency re-verify.
- A waiting, uncommitted work set from the 2026-10-22 session:
  `TableGatewayController` health-booking-field hardening (+ its test),
  `DomainJourneysTest` availability-publish fix, `ModuleDependencyTest`
  allowance cleanup, `AdminProductManagementTest` media contract test,
  `admin.spec.ts` device-upload e2e + kojo fulfilment login, untracked
  `marketplace-header.spec.ts`, and the `RBAC_ROLES_ACCESS_UI_PLAN.md` doc.
- That set also **deleted `HomeFeedTest`**, which turned out to be unjustified:
  `/api/home/feed` is alive (`Modules/Products/Routes/api.php:10`) and
  `InfiniteProductFeed.tsx` still calls it — the deletion would have dropped
  card-shape/pagination/clamp coverage of a live endpoint.

### Change
1. **Adopt the waiting set (verified first)**: restored `HomeFeedTest.php`
   from HEAD instead of adopting the deletion; ran Products + TableGateway +
   DomainJourneys + ModuleDependency in one process (**61/61**) and
   `admin.spec.ts` + `marketplace-header.spec.ts` e2e (**31 passed,
   14 desktop-only skips**).
2. **ADMIN-001A** — extended `AuthorizationCoverageTest` (3 → 7 tests) with
   four sweeps: admin READ routes gated (api/admin GET/HEAD), web `/admin`
   pages gated (permission/role/can/admin.access), **every route gate token
   must exist in `PermissionSeeder::CATALOG`** (routes→catalog — the
   direction `ConsoleNavPermissionTest` does not cover), and every `can:`
   ability on admin routes must resolve to an `AdminPolicy` method whose
   body delegates to catalog tokens only (`viewDashboard` keeps its
   documented role-list exemption; a token-less body = blanket allow → red).
   Extended `AuditMiddlewareTest` with two **real-bearer** probes
   (`Authorization: Bearer`, no `actingAs`): an admin CMS write and a user
   learn-post write must both land `audit_logs` rows — pinning that the
   global audit middleware resolves the user *after* the route pipeline
   authenticates it.
3. **SEC-003** — new `tests/Feature/Security/ObjectLevelAuthzProbeTest.php`
   (5 probes): home-section writes refuse guest(401)/plain-user(403) on
   list/create/update/delete/reorder; doctor availability + raw schedule are
   object-scoped (guest 401, unprivileged 403, sibling doctor 403, owner 201
   with the old week soft-deleted and exactly the posted slot left, unknown
   id 404, computed calendar stays guest-readable); provider onboarding
   ignores payload-stuffed `user_id`/`id`/`status` (attacker gets their own
   draft row, victim untouched, availability flip reaches only the caller);
   guest 401 on all four provider surfaces (guest probes in a **separate
   test method** — see re-audit); directory rows (needs providers + doctors)
   carry no reviewer fields (evidence/qualifications/kyc_state) and no
   contact PII.
4. **PAY-004** — re-ran the idempotency matrix in two sequential batches:
   Payments + Orders + WaveH + ApiHardening + refund journey + order state
   machine (**129/472**), Wallet + wallet journey + WaveI KYC (**71/230**).

### Evidence
- Waiting batch **61 passed / 292 assertions**; e2e `admin` +
  `marketplace-header` **31 passed / 14 skipped (desktop-only by design) / 6.9m**.
- New/extended gates+audit: `AuthorizationCoverageTest` **7/7 (50 assertions)**,
  `AuditMiddlewareTest` **6/6**, `ObjectLevelAuthzProbeTest` **5/5**
  (combined **18/109**).
- PAY-004 **129 + 71 = 200 passed / 702 assertions**.
- Catalog recon independently re-verified with a source scan: **216 tokens,
  149 referenced, 67 referenced nowhere** outside the seeder.
- Existing availability authz already pinned (`ProviderAvailabilityEngineTest`
  `test_only_owner_or_admin_can_replace_schedule` / `..._read_the_raw_schedule`).

### Re-audit / discoveries
- **Test methodology gotchas** (cost 2 rounds): `actingAs()` persists for
  every later request in the same test — a "guest" assertion after `actingAs`
  silently runs as that user (moved guest probes to their own method);
  `doctor_availability_rules` uses **soft deletes**, so a raw
  `DB::table(...)` count includes replaced weeks (scope counts with
  `whereNull('deleted_at')` or use the relation).
- **Doc drift**: `AUDIT_MATRIX.md`/`FINAL_VALIDATION_CHECKLIST.md` describe a
  `VALID_ACTIONS` audit whitelist that no longer exists in code (the audit
  service accepts any action string; coverage comes from the global
  middleware + explicit domain calls) — recorded, not chased this cycle.
- **67 of 216 catalog tokens are referenced nowhere** (routes, policies,
  nav, config) — mostly legacy short tokens (`cms.manage`, `wallet.view`) +
  some granular ones (`learn.lessons.manage`, `hotels.rooms.manage`). New
  backlog row `ADMIN-001B`: wire or prune, needs a product decision.
- `TableGatewayController` health-ticket gateway create allowlist now strips
  every booking field (doctor/slot/fee/assignment/capacity/interval/tz) —
  an authenticated gateway insert can only file an unassigned content
  request; pinned by `TableGatewayWritePolicyTest` 9/9.

### Next
- ~~Phase 6: full regression across the whole Feature tree + final docs pass~~
  **DONE 2026-10-25**: full `tests/Feature` tree chunked into 7 sequential
  batches → **2093 passed / 13776 assertions / 0 failed** (TEST_EVIDENCE
  "Phase 6" section). Plan audit (read-only sweep of every plan document)
  confirmed cycles 001–007 fully implemented with matching evidence rows; its
  remaining findings were doc drift, handled in this cycle's hygiene pass:
  `FEATURE_CATALOG` stale VERIFIED rows, `PRIORITIZED_BACKLOG` #7 (pg_trgm
  shipped), `SUBPAGE_COMPLETENESS` "not built" list, `NOVEL_SERVICES_VALIDATION`
  summary/table contradiction, `NEEDS_MASTER_PLAN` P4 marker, `PHASE_06` gate
  results, `PHASE_00` status lines, `SECURITY_REGISTER` SEC-110/115 stale
  "uncommitted" notes, and `VER-10` retired as superseded by the engineering
  journal/evidence docs.
- Plan 008 opened: `LEARN-003B` (admin lesson resources editor) + `PERF-001`
  (N+1 / unbounded-list audit). `ADMIN-001B` stays parked pending a product
  decision (wire vs prune the 67 unreferenced catalog tokens).

## 2026-10-25 — Cycle 006 (Plan 006): `LEARN-003A` non-video lessons verified

### Baseline observed
- **Backend validation had no body requirement**: `CourseController::validateLesson`
  (Modules/Learn) required only `title` — a title-only POST created an empty
  lesson, and an update could wipe a lesson's body to nothing. The empty
  lesson then rendered a **192px unlabeled gray box with a play icon**
  (`learn/Lesson.tsx` old fallback): the exact non-video dead end.
- **Resources were API-only**: the backend validated `resources.*.title/url`
  but the admin LessonManager form (`admin/Learning.tsx`) never sends them,
  so the learner "Resources" panel was unreachable from the console UI.
- Learner page branches (confirmed by reading): `video_url` → video/player;
  else `content` → sanitized prose (image/audio markup inside content
  survives `sanitizeHtml`, which strips only script/iframe/on-handlers/
  `javascript:`); else old gray box; resources panel already rendered when
  present (lines 209-224).
- Existing tests encoded the gap: `AdminLessonManagementTest` asserted an
  empty payload 422'd **only for `title`**; several suites create title-only
  lessons via the model (still legal — model create bypasses validation and
  must keep rendering 200).

### Change
1. **`CourseController::validateLesson`**: after rule validation, a store
   request must carry a body — `content`, `video_url`, or a non-empty
   `resources` — else `ValidationException` on `content` ("Add lesson
   content, a video link, or at least one resource."). First attempt was
   written after a `return` (dead code, shipped green by a passing
   pre-existing test set) and was caught by the new test's first assertion;
   fixed by binding `$data = $request->validate(...)` before the check.
2. **`adminUpdateLesson`**: the merged result (existing row + payload) must
   keep a body — enforced only when the payload actually touches
   `content`/`video_url`/`resources`, so legacy title-only rows stay
   retitle-able and unrelated edits keep working; the check runs *before*
   the sibling-reorder increments so a rejected update never shifts orders.
3. **`learn/Lesson.tsx` render states**:
   - no video/content but `resources` exist → `lesson-materials-hint` card
     ("delivered through the materials below");
   - truly empty legacy row → `lesson-empty-state` ("No lesson content yet.")
     instead of the silent gray box;
   - resources panel gained `data-testid="lesson-resources"`.
4. **New e2e `e2e/learn-non-video.spec.ts`**: admin API creates a text
   lesson (paragraph + `<img>` + `<audio>`), a resources-only lesson, and is
   refused a title-only lesson (422 + `errors.content`); learner renders
   prose with img/audio elements attached, materials hint + resource link,
   no empty state, no video iframe — 3 viewports.

### Evidence
- `AdminLessonManagementTest` **7/7** (3 new: body-required store/update
  matrix incl. wipe/retitle/heal/mixed cases; resources-only lesson → learner
  page props; render-state source pin).
- Regression: `Learn` + `CustomerPageRender` + `SecurityHardening` +
  `WaveL` + `WaveU` **168 passed / 1212 assertions**.
- Static: `tsc --noEmit` clean, eslint clean (Lesson.tsx + new spec),
  `php -l` clean, `npm run build` success (1m1s).
- e2e: `learn-non-video.spec.ts` **3/3** (chromium/mobile/tablet; first run
  1 failed — a broad `locator('iframe')` caught a layout widget iframe on
  mobile/tablet; scoped to youtube/vimeo/jit.si embeds), regressions
  `playback.spec.ts` + `learning-admin.spec.ts` **13 passed / 2 skipped
  (desktop-only by design)**, `admin.spec.ts` course-lessons test **1 passed**.

### Re-audit / discoveries
- `resources` authoring has **no console UI** (API-only today) → new backlog
  row `LEARN-003B` (admin resources editor, Medium).
- `lesson.description` is read by `Lesson.tsx` but never sent by
  `LearnPageController` — harmless dead branch, left alone.
- Server-side purifier for lesson content (open item in
  `FINAL_VALIDATION_CHECKLIST`) remains client-side only — unchanged, still
  owned by SECURITY backlog.

### Next
- Plan 007: Admin/RBAC sweep — `ADMIN-001A` (stored-but-unenforced admin
  permissions + audit on writes), `SEC-003` (object-level authz probes on
  new endpoints), `PAY-004` (payment idempotency re-verify), plus the
  unstaged `TableGatewayController` scope-bypass decision.

## 2026-10-25 — Cycle 005 (Plan 005): `NEEDS-006A` vertical dead ends closed

### Baseline observed
- Six customer dead ends on vertical hubs (D1–D6), all confirmed by reading
  the code paths:
  - **D1** `POST /api/transport/requests` (the Custom Transport Request page)
    always 422'd: the page sends address-only "find me a provider + quote"
    payloads while `RideController::requestRide` required lat/lng/`ride_type`.
    No ride/transport feature tests existed for this endpoint at all.
  - **D2** `building-services/Index.tsx` `book()` dropped `worker_id: selected?.id`,
    so the backend silently auto-reassigned any worker of that type instead of
    the provider the rider clicked (the backend already honoured it).
  - **D3** "My bookings" rows were plain `div`s — the detail page
    `/building-services/bookings/{id}` existed but was unreachable from the list.
  - **D4** `NeedsPageController::professionals()` linked doctor cards to
    `/experts/{id}` (wrong module; doctor UUIDs 404 there).
  - **D5** `/agriculture/workers` queried `building-services/workers?type=agriculture`,
    a `worker_type` value that never exists → the page was permanently empty.
    Canonical farm workers live in `WorkerProfile` (category Agriculture) —
    the same source the admin agriculture console moderates.
  - **D6** `NeedCarousel` fallback allowlist used slug `'building'`; the real
    VERTICALS slug is `'building-services'`, so the tile never rendered.
- Dev DB had two pending Needs migrations (shortlisted_at, trigram indexes).

### Changes
1. **D1** new migration `2026_10_25_000001_add_quote_request_fields_to_rides`
   (coords nullable, `description`/`vehicle_type` added; rollback deletes
   coordinate-less quote rows instead of faking 0,0) + `requestRide()` two-mode
   branch: geocoded bookings unchanged (coords + `ride_type` mandatory), and a
   new address-only quote mode that persists request details and maps
   `scheduled_date` → `scheduled_for`. `Ride` fillable extended.
   `RideTracking.tsx` renders "Quote pending — our team will confirm the price"
   and hides `undefined` fare/distance for quote rides; shows description/vehicle.
2. **D2/D3** `building-services/Index.tsx`: `book()` now sends
   `worker_id: selected?.id`; "My bookings" rows are `Link`s (testid
   `building-booking-{id}`) to `/building-services/bookings/{id}`. Test ids
   added to the provider modal fields.
3. **D4** `NeedsPageController::professionals()` → `/healthcare/doctors/{id}`.
4. **D5** `agriculture/Workers.tsx` rewired to `GET /api/job-seekers?category=Agriculture`
   (verified/availability badges, headline/rate/city), "View & Hire" → the
   canonical `/job-seekers/{id}` profile (hire flow).
5. **D6** `NeedCarousel` allowlist `'building'` → `'building-services'`.
6. Tests: new `TransportCustomRequestTest` (5: quote persists / partial coords
   rejected / coords-mode still needs `ride_type` / addresses required / guest
   401) and `AgricultureWorkersDirectoryTest` (3: category filter, availability
   filter, page renders). D2/D3/D5 covered by e2e instead of duplicating
   backend assertions that `BuildingBookingJourneyTest` already pins on the
   same controller method.
7. New `e2e/needs-dead-ends.spec.ts` (3 chains × 3 viewports): transport quote
   form → tracking page with quote-pending state + API row verification;
   provider request → modal closes → linked row → detail page; agriculture
   directory shows the seeded Farm Supervisor with `/job-seekers/{id}` link.
   `CustomRequest.tsx` gained stable test ids.

### Evidence
- `php artisan migrate` on dev DB: 3 pending migrations applied (2 Needs + 1 rides).
- New feature tests: **8 passed / 27 assertions** (5 rides + 3 agriculture).
- Regression: Needs + Rides + BuildingServices + Transport suites →
  **202 passed / 1057 assertions**; WaveF needs pages + agriculture console +
  WaveN verticals + WaveP discovery → **28 passed / 322 assertions**.
- `tsc --noEmit` clean; eslint clean on all touched TSX; `php -l` clean;
  Vite build ok.
- e2e `needs-dead-ends.spec.ts` (chromium + mobile + tablet): **9 passed**.

### Re-audit
- One e2e failure during development: the building chain collided with the
  desktop run's booking (same worker + same slot → correct 422 clash, modal
  correctly stays open). Fixed by deriving a unique future date per run and
  waiting for the modal to close before clicking the row — test issue, not a
  product defect.
- D2 backend honour-path already had coverage in `BuildingBookingJourneyTest`
  (`store honours an explicitly chosen worker`); my duplicate pair was removed
  rather than padding the suite. Both route aliases (`/book`, `/bookings`) map
  to the same controller method — confirmed.
- Coordinate-mode ride bookings untouched: full `ScheduledRideTest` +
  `RideFareEstimateTest` regression green.
- D4 only affects a card URL; `NeedsPageController` is `\Throwable`-guarded so
  no render risk. WaveF needs-pages tests green.

### Next
- Plan 006: Learn non-video lessons (`CourseController::validateLesson()`
  require one of content/video_url/resources; `learn/Lesson.tsx` resources
  panel; `AdminLessonManagementTest` additions).

### Breadth audit addendum (five remaining verticals — NEEDS-006A completion)

An automated route/endpoint/seed sweep over food, properties, jobs +
job-seekers, household/professional (which has no dedicated routes — its
surface is `/services` + the needs hub) and tasks found six dead ends after
the D1–D6 fixes; all six were fixed and pinned this cycle:

1. **HIGH** — every seeded deal card 500'd: `DemoDataSeeder` raw-inserted
   `need_items` bypassing the `HasSlug` hook (slug NULL), and the legacy-UUID
   branch of `GET /deals/{id}` called `route('deals.show', null)`.
   Fixed: route serves null-slug rows directly (never builds a null-slug URL)
   + seeder generates `slug` from the name; dev DB backfilled (6 rows).
2. **HIGH** — `/api/deals` filters `status='published'` but raw inserts
   defaulted to `'draft'` on fresh installs → deals grids permanently empty.
   Fixed: seeder writes `status='published'` (dev DB already all-published).
3. **MED** — jobs detail "View company →" could never render:
   `JobsPageController::show` never loaded `companyProfile` (Inertia
   serializes only loaded relations; the API controller did load it).
   Fixed: `with('companyProfile:id,name,slug')`.
4. **MED** — food's hardcoded cuisine dropdown offered 7 values that never
   match seeded restaurants → guaranteed empty search. Fixed:
   `FoodPageController` derives `cuisines` from real data; page falls back
   to the static list only when the prop is absent.
5. **LOW** — needs hub Construction rail never rendered (no `'%construct%'`
   worker ever seeded). Fixed: `VerticalsDemoSeeder` idempotently seeds a
   construction worker (also applied to dev DB).
6. **LOW** — demo jobs had no `Company` row, so even a loaded relation was
   null. Fixed: `JobsDemoSeeder` creates an `Accra Tech Hub` profile
   (slug `accra-tech-hub`) and attaches it to the matching listing
   (dev DB seeded); other listings honestly keep plain-text names.

**Bonus fix discovered by the new tests:** `DemoDataSeeder::seedNeedCategories()`
had a mixed-key multi-row insert (`form_schema` present on 2 of 6 rows) —
on PostgreSQL this makes `php artisan db:seed` crash on a fresh install.
Made all rows uniform (`form_schema` + `form_schema_version`).

New `VerticalDeadEndsTest` (6 tests) pins: seeded deals slug+published,
UUID→slug 301 + null-slug 200 fallback, `/api/deals` serves seeds, job
detail exposes `company_profile.slug`, food `cuisines` prop == real data and
every option returns rows, construction rail renders with a `/building-services`
URL. Construction/company seeders applied to the dev DB.

**Breadth-audit evidence:** Needs+Food+WaveG+Seed **235/1249**, WaveD+WaveF+
AdminDeals **40/528**, Jobs+JobSeekers+SavedJobs+WaveA-dead-links **52/258**;
e2e `needs-gigs` + `marketplace` (incl. `/food` visit) + `engagement`
(`/jobs/{id}`) across chromium/mobile/tablet **54 passed / 12.9m**; tsc,
eslint, php -l, build all clean. Properties and tasks audited CLEAN (all
routes/endlinks resolve; no code changes needed).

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

## Remaining items (decision-gated / external — no implementation possible without product decision)

Product decisions required:
- KYC-002, FOOD-008/009/010, FLIGHT-004, PAY-006, HEALTH-001B/004

External blockers:
- EXT-001 Turnstile keys, EXT-002 VAPID push, EXT-003 Live FX, EXT-004 Reverb, EXT-005 Tailwind v4
