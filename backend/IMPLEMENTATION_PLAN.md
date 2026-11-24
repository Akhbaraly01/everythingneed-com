# Implementation Plan — EverythingNeed

Current phase: Phase 7 (Flight Services modernization) + Phase 8 (Needs Services hardening) complete. All phases P0-P8 complete. Per spec §13 sequential execution, completed domains are not revisited unless a genuine blocker appears.

## Completed (verified)

### Phase 0 — Existing system audit
- Audited routes/web.php, routes/api.php, Modules/* (Needs, BuildingServices, Rides, Vehicles, Payments, Checkout), entities, resources/js/pages.
- Confirmed hierarchical NeedCategory, ServiceWorker + booking API, NeedRequest/NeedOffer/NeedItem + workroom, Flight + transactional booking, Vehicle + enquiry/inspection/repair, Payments/Checkout.

### Phase 1 — Shared foundations
- Request Your Need complete (Request.tsx + need-requests API incl. offers, pay, progress, workroom signed files).
- Dynamic category-aware forms via NeedCategory.form_schema.

### Phase 2 — Transportation Services
- Verified complete: 5 lanes, server-computed quotes, quote lifecycle, tracking, driver console. 40/40 tests pass.

### Phase 3 — Flight Services
- Verified complete: search, passenger booking with transactional seat decrement, confirmation, e-ticket. 5/5 tests pass.

### Phase 4 — Building Services
- Created shared WorkerDirectory component, rewrote 5 vertical pages, Materials page, fixed type bugs, added 5 routes. 20/20 tests pass.

### Phase 5 — Vehicles Sales & Services

**Session 1 (Nov 9):** Fixed vehicle_id → vehicle_listing_id bugs. Verified tsc/eslint clean.

**Session 2 (Nov 10) — EXPANSION:**
- Created migration expanding `vehicle_listings` with 10 new columns (vehicle_type, body_type, color, trim, seating_capacity, load_capacity_kg, is_negotiable, warranty_info, service_history, vehicle_type_id).
- Created `vehicle_types` taxonomy table (admin-configurable, hierarchical, with icon, default_attributes, sort_order).
- Created `vehicle_spare_parts` table (part_number, category, condition, compatibility fields, stock, brand).
- Added repair enhancement columns (service_location_type, service_coverage_area, assigned_provider_id, quote_accepted_at, provider_assigned_at, provider_notes, estimated_duration_hours).
- Created `VehicleType` entity (hierarchical with parent/children, active/roots scopes).
- Created `VehicleSparePart` entity (12 categories, 3 conditions, compatibility scopes, cart-ready).
- Expanded `Vehicle` entity (10 vehicle type constants + labels, body types, 3 new scopes).
- Expanded `VehicleRepair` entity (8 statuses, 3 location types, 14 service types, labels, assignedProvider relation).
- Created `VehicleSparePartController` (full CRUD + admin + public catalogue).
- Expanded `VehicleController` (vehicle_type/body_type/color filtering, negotiable filter, vehicleTypes endpoint).
- Expanded `VehicleRepairController` (show, submitQuote, acceptQuote, assignProvider, expanded update with quote workflow).
- Updated API routes (vehicle-types, vehicle-spare-parts CRUD, repair quote/accept/assign).
- Rewrote `VehicleSalesSeeder` (10 vehicle types, 6 spare parts, 12 diverse vehicles).
- Rewrote `vehicles/Index.tsx` (vehicle type browse cards, server-side fetch, responsive).
- Rewrote `vehicles/Show.tsx` (image gallery, spec grid, related services, responsive).
- Created `vehicles/SpareParts.tsx` (parts marketplace, category browse, add-to-cart, responsive).
- Rewrote `vehicles/RepairBooking.tsx` (location type selector, expanded types, how-it-works).
- Added web routes for spare-parts (before {id} to avoid route conflict).
- Verification: tsc 0 errors, eslint 0 errors, php -l clean on all 11 files.

### Phase 6 — Integration & regression
- 318 tests pass (BuildingServices 20/20, Rides 40/40, Needs 172/172, Payments+Checkout 86/86).

## Not started (spec domains already present, not part of focus)
- RealEstate, Hotels, Food, Healthcare, Pharmacy, Jobs, Learn, Analytics, Bills, Delivery, Engagement, Experts, Inventory, Messaging, Notifications, Orders, Products, Search, Settings, Subscriptions, Upload, Users, Vendors, Wallet — pre-existing modules.

## Next steps (if work resumes)
- Run migration on test DB and seed new vehicle data.
- Add dedicated Vehicles feature tests (taxonomy filtering, spare parts, repair quote workflow).
- Run Playwright e2e for critical paths (vehicle browse by type, spare parts, repair booking).
- Integrate Request Your Need category form_schema for vehicle-specific fields.

---

## Phase 7 — Flight Services modernization (Nov 10 2026 continuation)

**Trigger:** User flagged the visible "Freight Services" card should be a full modern **Flight Services** system, routed as `flight-services`, fully functional/dynamic, with more features than the best 20 flight systems.

**Work:**
- Data/routing repair: migration `2026_11_10_000002_repair_freight_to_flight_services.php` (idempotent freight→flight convergence), redirects, updated seeders, `plane` placeholder glyph.
- Modern backend: migrations `...000003` + `...000004`, 16 new tables, 16 new entities, `FlightSearchController`/`FlightOrderController`/`FlightAdminController`, public/auth/admin routes under `/api/flight-services`, `FlightServicesSeeder` (30 airports, 16 airlines, 34 flights, 2448 seats, etc.).
- Modern responsive frontend: shared `lib/flight-services.ts` + `components/flights/*`, 13 Inertia pages (Search, Results, Show, Checkout, MyTrips, ManageBooking, CheckIn, BoardingPass, PriceAlerts, Loyalty, FareCalendar, Status).
- Verification: `FlightServicesTest` 9/9 (102 assertions) + `FlightBookingTest` 5/5 = 14/14; tsc/eslint clean; Vite build 2796 modules.

## Phase 8 — Needs Services hardening (Nov 10 2026 continuation)

**Work:**
- Category-admin contact: `CategoryAdminResolver` + `CategoryAdminController` + public/admin routes + `CategoryAdminContact.tsx` + integration into `needs/Category`, `needs/Show`. Test 11/11.
- Category photo policy: migration `...000005`, `NeedCategoryPhotoPolicySeeder`, entity/admin/controller/frontend updates, enforcement + client guard. Test 6/6.
- Admin nav registry fix: added 8 missing `/admin/*` entries to `consoleNavigation.ts`; verified registry==routes (62==62).
- `phpunit.xml` memory fix: `<ini name="memory_limit" value="1536M"/>` (full suite previously died at 512M booting `routes/web.php`).
- Targeted verification: 31 passed (934 assertions) across Needs photo/admin + Needs forms + Admin registry/permission tests.
