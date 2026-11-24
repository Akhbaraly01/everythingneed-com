# EVERYTHINGNEED — Complete System Audit & Requirement Traceability Matrix

> **Phase:** READ-ONLY Inspection (no modifications made)
> **Date:** November 10, 2026
> **Auditor:** AI Agent (automated)
> **Scope:** HOME, NEEDS, LEARN, HEALTHCARE, ACCOUNT — all 5 service areas

---

## 1. System Metrics Summary

| Metric | Value |
|--------|-------|
| Total Routes | 1,334 |
| Migrations | 173 (0 pending) |
| Domain Modules | 37 |
| Test Files | 324 (314 Feature, 9 Unit) |
| Seeders | 46 |
| Frontend Pages | ~200+ Inertia pages |
| TypeScript Errors | 0 |
| Database | PostgreSQL with UUID PKs |

### Database Record Counts
| Table | Count |
|-------|-------|
| users | 89 |
| products | 198 |
| courses | 184 |
| home_page_sections | 14 |
| medicines | 15 |
| prescriptions | 4 |
| lab_tests | 41 |
| aid_requests | 82 |
| aid_donations | 80 |
| need_provider_profiles | 0 |
| wallets | 4 |
| health_tickets | 197 (home_visit: 80, in_person: 37, virtual: 80) |
| airports | 80 |
| flights | 112 |

---

## 2. Shared Booking/Pricing Engine (Req 9–13)

### Status: ✅ IMPLEMENTED (with gaps in integration)

**Core Engine Layer** (`app/Services/Engines/`):

| Engine | File | Purpose | Status |
|--------|------|---------|--------|
| PricingEngine | `app/Services/Engines/PricingEngine.php` | Line totals, tax, discounts, coupons | ✅ 35 lines |
| BookingEngine | `app/Services/Engines/BookingEngine.php` | Generic booking lifecycle + state machine + audit | ✅ 45 lines |
| OrderEngine | `app/Services/Engines/OrderEngine.php` | Multi-vendor order splitting with commission | ✅ 49 lines |
| CommissionEngine | `app/Services/Engines/CommissionEngine.php` | Platform commission + vendor payout | ✅ 29 lines |

**Module-Level Pricing Services:**

| Service | Module | Purpose | Status |
|---------|--------|---------|--------|
| PricingServiceInterface | `Core/Services/Contracts/` | Interface for line totals, tax, inclusive tax extraction | ✅ |
| PricingService | `Core/Services/` | Implementation of interface | ✅ Bound in AppServiceProvider |
| FareEstimator | `Modules/Rides/Services/` | Haversine distance, 5 tiers, surge pricing, booking fee, ±band | ✅ 214 lines |
| TransportPricingService | `Modules/Rides/Services/` | 5 verticals (passenger/moving/delivery/equipment/flight), tier multipliers, minimums | ✅ 135 lines |
| TransportBookingService | `Modules/Rides/Services/` | State machine (6 statuses), lockForUpdate, idempotency keys, event trail | ✅ 168 lines |
| QuoteEstimator | `Modules/Needs/Services/` | Cost-guide-based quote estimation, quantity scaling | ✅ 51 lines |

### GAP: Engine Integration Coverage
- **PricingEngine** is only consumed by `OrderEngine` for product orders.
- **BookingEngine** is generic but only creates `Booking` entity records — NOT consumed by Healthcare, Needs, or Rides modules.
- **TransportPricingService** and `FareEstimator` are NOT integrated with the central `PricingEngine` — they are standalone.
- **Healthcare** has NO pricing engine integration — consultation fees come directly from the Doctor entity (`consultation_fee`, `virtual_fee`, `home_visit_fee`).
- **Needs** uses `QuoteEstimator` which reads `NeedCostGuide` but doesn't interface with `PricingEngine`.

**Verdict:** The shared engine exists (req 9 satisfied structurally) but is NOT universally consumed across all modules (req 13 not fully satisfied).

---

## 3. Healthcare Area (Req 22–35)

### 3.1 Consultation Modes (Req 22–23)

**Status: ⚠️ PARTIAL**

Current consultation types in the system:
- `in_person` ✅
- `virtual` ✅
- `home_visit` ✅

**GAP: Missing 4th mode — "Virtual at center" (Req 23-B)**
- The master prompt requires 4 distinct consultation modes.
- The `BookAppointment::consultationType()` method only validates `['in_person', 'virtual', 'home_visit']`.
- The `BookAppointmentRequest` validation only accepts `'nullable|string|in:in_person,virtual,home_visit'`.
- No `virtual_at_center` type exists anywhere in the codebase.
- Database `consultation_type` column is `varchar(20)` — would accommodate the new type.

### 3.2 Self-Service Mode (Req 22)

**Status: ⚠️ PARTIAL**
- `BookAppointmentRequest.php` mentions "self-service virtual flow" in a comment (line 15) referring to preferred date/time inputs.
- This is NOT a distinct consultation mode — it's the random-assignment virtual booking path.
- No separate "Self Service" category/type exists in the data model.

### 3.3 Pharmaceutical Services Rename (Req 28)

**Status: ❌ NOT IMPLEMENTED**

Current state:
- Web route: `/healthcare/prescriptions` → `HealthcarePageController::prescriptions()` → renders `healthcare/Prescriptions.tsx`
- The page title is "My prescriptions" (no "Pharmaceutical Services" label)
- API route: `/api/prescriptions` and `/api/prescriptions/{id}/order` in `Modules/Pharmacy/Routes/api.php`
- The `Prescriptions.tsx` page calls `POST /api/prescriptions/{id}/order` for "Send to pharmacy"

**Required:** Rename route to `/healthcare/pharmaceutical-services` with a 301 redirect from `/healthcare/prescriptions` → `/healthcare/pharmaceutical-services`.

**Note:** A separate `/healthcare/pharmacy` route DOES exist (line 746 of web.php) which renders `pharmacy/Index` — this is the pharmacy marketplace. The prescription management page is separate from the pharmacy marketplace.

### 3.4 Pharmacy Marketplace (Req 29–30)

**Status: ✅ IMPLEMENTED**

- `Modules/Pharmacy/` module exists with:
  - **Entities:** `CartItem`, `Medicine`, `Prescription`
  - **Controllers:** `MedicineController`, `PharmacyAdminController`, `PharmacyOrderController`, `PrescriptionController`
  - **Routes:** Full CRUD for medicines, orders (create/cancel), admin fulfillment (confirm→process→ship→deliver→cancel), prescription oversight
  - **Frontend pages:** `pharmacy/Index.tsx`, `pharmacy/Show.tsx`, `pharmacy/Cart.tsx`, `pharmacy/OrderTracking.tsx`, `pharmacy/OrderConfirmation.tsx`, `pharmacy/PrescriptionUpload.tsx`

**Prescription Classification (Req 30):**
- `medicines` table has `requires_prescription` boolean column (4 of 15 medicines require prescription).
- **GAP:** No `classification` column exists — only a boolean `requires_prescription`. The master prompt may require a more granular classification (OTC / Rx / Controlled).

### 3.5 Healthcare Aid/Donation System (Req 31–32)

**Status: ✅ IMPLEMENTED**

- **Entities:** `AidRequest.php`, `AidDonation.php`
- **Controller:** `AidController.php` (12KB)
- **Routes:**
  - Public: `GET /api/health/aid` (approved/funded only), `GET /api/health/aid/{id}`
  - Authed: `GET /api/health/aid/mine`, `GET /api/health/aid/donations`, `POST /api/health/aid` (create request), `POST /api/health/aid/{id}/donate`
  - Admin: `GET /api/admin/healthcare/aid` (list), `PUT /api/admin/healthcare/aid/{id}` (decide)
- **Frontend pages:** `healthcare/Aid.tsx`, `healthcare/AidDetail.tsx`, `healthcare/MyAid.tsx`
- **Data:** 82 aid requests, 80 aid donations seeded
- **Admin page:** `admin/healthcare/aid` route exists

### 3.6 Laboratory Services (Req 33–35)

**Status: ✅ IMPLEMENTED**

- **Entities:** `LabTest.php`, `LabBooking.php`
- **Controller:** `LabController.php` (12KB)
- **Routes:**
  - Public: `GET /api/health/labs` (catalog), `GET /api/health/labs/{id}` (detail)
  - Authed: `POST /api/health/labs/book`, `GET /api/health/labs/bookings`, `GET /api/health/labs/bookings/{id}`, `POST /api/health/labs/bookings/{id}/pay`, `POST /api/health/labs/bookings/{id}/cancel`
  - Admin: `GET /api/admin/healthcare/labs`, `POST /api/admin/healthcare/labs`, `GET /api/admin/healthcare/labs/bookings`, `PUT /api/admin/healthcare/labs/{id}`, `DELETE /api/admin/healthcare/labs/{id}`
- **Frontend pages:** `healthcare/Labs.tsx`, `healthcare/LabShow.tsx`, `healthcare/LabBooking.tsx`, `healthcare/LabBookingDetail.tsx`, `healthcare/LabBookings.tsx`
- **Data:** 41 lab tests seeded
- **Admin page:** No dedicated admin page route — admin manages via API only.

---

## 4. Live Chat / Support System (Req 15–21)

### 4.1 Support Ticket System

**Status: ✅ IMPLEMENTED**

- **Module:** `Modules/Messaging/`
- **Entities:** `Ticket`, `TicketMessage`, `TicketEvent`, `ChatConversation`, `ChatMessage`, `Department`
- **Controllers:** `TicketController.php` (180 lines), `ChatController.php`
- **Routes:**
  - Tickets: `GET/POST /api/tickets`, `GET /api/tickets/{id}`, `POST /api/tickets/{id}/assign-department`, `POST /api/tickets/{id}/close`, `POST /api/tickets/{id}/escalate`
  - Chat: `GET /api/chat/conversations`, `POST /api/chat/conversations`, `GET /api/chat/users`, `GET/POST /api/chat/{conversationId}/messages`
  - Admin: `GET /api/admin/support/tickets`, `GET /api/admin/support/tickets/{id}`, `PATCH /api/admin/support/tickets/{id}/assign`, `GET /api/admin/support/agents`
- **Frontend pages:** `tickets/Index.tsx`, `tickets/Create.tsx`, `tickets/Show.tsx`
- **Web routes:** `/account/support`, `/account/support/create`, `/account/support/{id}`, `/tickets`, `/tickets/create`, `/tickets/{id}`
- **Admin pages:** `/admin/support`, `/admin/support/tickets`, `/admin/support/{id}`

### 4.2 RBAC Enforcement (Req 18)

**Status: ✅ IMPLEMENTED**
- `TicketController.php` separates internal notes from customer-visible messages.
- Admin support routes require `permission:support.tickets.view` and related permissions.
- Messaging admin routes require `permission:messaging.overview.view`.

### 4.3 Realtime / Binance-Style Chat (Req 15–17, 19–21)

**Status: ⚠️ PARTIAL**

- **Reverb** is configured (`config/reverb.php`) — Laravel's first-party WebSocket server.
- **GAP:** No broadcasting events found in the codebase — `grep` for `ShouldBroadcast`, `Broadcast::`, broadcasting-related code returned empty.
- **GAP:** No `laravel-echo` or `Pusher` references in frontend TypeScript files.
- The chat system uses **HTTP polling** via standard API calls (`GET /api/chat/{id}/messages`) — NOT realtime WebSocket push.
- The "Binance-style floating chat widget" from the master prompt is NOT present — no `ChatWidget`, `LiveChat`, `SupportChat`, or floating chat component found in `resources/js/components/`.

**Verdict:** The ticket/chat system works via HTTP request/response. Realtime WebSocket push is NOT wired. The floating Binance-style chat widget is NOT implemented.

---

## 5. HOME Area (Req 36–37)

### 5.1 Homepage Products (Req 36–37)

**Status: ⚠️ PARTIAL**

- `home_page_sections` table has columns: `id`, `name`, `slug`, `is_active`, `order`, timestamps.
- 14 sections exist (Featured, Services, Healthcare, etc.)
- **GAP:** The table uses `slug` and `name` — NOT `section_key` (no `section_key` column exists).
- 198 products in the database.
- Homepage feed: `GET /api/home/feed` → `ProductController@homeFeed` — supports infinite scroll.
- **GAP:** Master prompt requires "~100 real products displayed with See More" — the feed endpoint exists but it's unclear if the frontend renders 100 products initially with a "See More" expansion pattern.
- `HomePageController@root` serves the root `/` route.

### 5.2 Homepage Section Schema

The `home_page_sections` table does NOT have a `section_key` column — it uses `slug` instead. Any code or documentation referencing `section_key` is incorrect. The actual schema:
```
id (uuid), name (varchar), slug (varchar), is_active (bool), order (int), created_at, updated_at, deleted_at
```

---

## 6. NEEDS Area

### 6.1 Request Your Need Workflow

**Status: ✅ IMPLEMENTED**

- **Module:** `Modules/Needs/` with 16 entities
- **Key entities:** `NeedRequest`, `NeedCategory`, `NeedOffer`, `NeedBooking`, `NeedCostGuide`, `NeedProviderProfile`, `NeedMilestone`, `NeedEscrow`, `NeedTimesheet`, `NeedScopeChange`, `FraudFlag`, `TaskPost`, `TaskApplication`
- **Controllers:** `NeedController`, `NeedRequestController`, `NeedBookingController`, `NeedEscrowController`, `NeedCostGuideController`, `CategoryAdminController`, `ProviderProfileController`, `WorkroomController`, `TaskController`, `NeedAttachmentController`, `SavedItemController`
- **Routes:** Full admin + public + authed routes for categories, cost guides, disputes, fraud flags, listings, offers, providers
- **"Request Your Need" CTAs:** Present across multiple verticals

### 6.2 Need Provider Profiles

**Status: ❌ GAP**
- `need_provider_profiles` table exists but has **0 records**.
- 142 need offers exist, but no provider profiles are seeded.
- This means the provider directory is empty — providers exist (via offers) but their profiles aren't populated.

### 6.3 Escrow System

**Status: ✅ IMPLEMENTED**
- `NeedEscrowController` exists with escrow management.
- Milestone-based payment release is supported.

---

## 7. LEARN Area

### 7.1 Course System

**Status: ✅ IMPLEMENTED**

- **Module:** `Modules/Learn/`
- **Routes:** Full CRUD for courses, lessons, enrollment, certificates, notes, playlists, comments, likes, follows
- **Data:** 184 courses, with categories, instructors, lessons
- **Frontend pages:** Learn catalog, course detail, lesson pages, certificates, playlists
- **Admin:** Course management with lesson CRUD, status management, review queue
- **GAP:** `courses` table has NO `is_published` column — status management is via a separate `status` field (likely published/draft/review states handled differently).

### 7.2 Certificate System

**Status: ✅ IMPLEMENTED**
- Certificate verification by code, download, issue, my-certificates — all routes present.

---

## 8. ACCOUNT Area

### 8.1 Account Pages

**Status: ✅ IMPLEMENTED**

Frontend pages: Dashboard, Profile, Addresses, Bookings, BookingDetail, Applications, ChangePassword, PaymentMethods, Reviews, Sessions, Privacy, HealthcareHistory, FinancialServices

### 8.2 Wallet System

**Status: ⚠️ PARTIAL**
- `Modules/Wallet/` module exists.
- **GAP:** Only 4 wallet records for 89 users — wallet coverage is ~4.5%.
- Users without wallets cannot receive payouts from orders, ride earnings, or escrow releases.

### 8.3 Account Routes

- `/account/needs`, `/account/needs/{id}` — needs management
- `/account/messages`, `/account/messages/{id}` — messaging inbox
- `/account/support` — support tickets
- `/account/learning` — learning history
- `/account/healthcare-history` — healthcare history
- `/account/bookings` — general bookings

---

## 9. RBAC & Security (Req 41–44)

### 9.1 RBAC

**Status: ✅ IMPLEMENTED**
- 878 rows in `role_permissions` table across 39 distinct roles.
- Permission middleware: `permission:xxx.yyy.zzz` pattern used throughout route definitions.
- Module-level permission gates verified: healthcare, pharmacy, needs, support, messaging.
- No standalone `permissions` table — RBAC stored in `role_permissions` (junction table pattern).

### 9.2 Security Observations
- `TableGatewayWritePolicyTest` exists — verifies direct table writes are blocked.
- Architecture tests enforce module boundaries (`ModularMonolithTest`, `ModuleDependencyTest`).
- Sanctum session + token authentication.
- Prescription entity uses soft deletes (`deleted_at`).
- Healthcare `appointmentDetail()` enforces patient ownership (403 if not owner).
- `TicketController` separates internal notes from customer messages.

---

## 10. Full Module Inventory (37 Modules)

| # | Module | Status | Notes |
|---|--------|--------|-------|
| 1 | Admin | ✅ | Admin console controllers |
| 2 | Analytics | ✅ | Analytics tracking |
| 3 | Authentication | ✅ | Sanctum auth |
| 4 | Bills | ✅ | Billing system |
| 5 | Bookings | ✅ | Central booking entity |
| 6 | BuildingServices | ✅ | Building/construction services |
| 7 | Categories | ✅ | Category management |
| 8 | Checkout | ✅ | Checkout flow |
| 9 | Delivery | ✅ | Delivery logistics |
| 10 | Engagement | ✅ | User engagement |
| 11 | Experts | ✅ | Expert directory |
| 12 | Food | ✅ | Food/restaurant services |
| 13 | Healthcare | ✅ | Healthcare (see §3) |
| 14 | Hotels | ✅ | Hotel booking |
| 15 | Inventory | ✅ | Inventory management |
| 16 | JobSeekers | ✅ | Job seeker profiles |
| 17 | Jobs | ✅ | Job listings |
| 18 | Learn | ✅ | Education/courses (see §7) |
| 19 | Messaging | ✅ | Tickets + chat (see §4) |
| 20 | Needs | ✅ | Request Your Need (see §6) |
| 21 | Notifications | ✅ | Notification system |
| 22 | Orders | ✅ | Order management |
| 23 | Payments | ✅ | Payment processing |
| 24 | Pharmacy | ✅ | Pharmacy marketplace (see §3.4) |
| 25 | Products | ✅ | Product catalog (198 items) |
| 26 | RealEstate | ✅ | Property listings |
| 27 | Reviews | ✅ | Review system |
| 28 | Rides | ✅ | Transport + Flight Services |
| 29 | Search | ✅ | Search infrastructure |
| 30 | Services | ✅ | Service marketplace |
| 31 | Settings | ✅ | System settings |
| 32 | Subscriptions | ✅ | Subscription management |
| 33 | Upload | ✅ | File upload handling |
| 34 | Users | ✅ | User management |
| 35 | Vehicles | ✅ | Vehicle marketplace + repair |
| 36 | Vendors | ✅ | Vendor management |
| 37 | Wallet | ✅ | Wallet system (low coverage) |

---

## 11. Gap Analysis Summary

| # | Gap | Severity | Requirement | Area |
|---|-----|----------|-------------|------|
| 1 | **No `/healthcare/pharmaceutical-services` route** — only `/healthcare/prescriptions` exists | HIGH | Req 28 | Healthcare |
| 2 | **No 4th consultation mode "virtual at center"** — only 3 types (in_person, virtual, home_visit) | HIGH | Req 23-B | Healthcare |
| 3 | **No "Self Service" as a distinct consultation type** — only referenced as a comment | MEDIUM | Req 22 | Healthcare |
| 4 | **No Binance-style floating chat widget** — support is ticket-based via HTTP only | HIGH | Req 15–17, 19–21 | Support |
| 5 | **No realtime WebSocket broadcasting** — Reverb configured but no events/ShouldBroadcast classes | HIGH | Req 19–21 | Support |
| 6 | **Shared pricing engine NOT universally consumed** — modules have their own pricing logic | MEDIUM | Req 13 | Architecture |
| 7 | **`need_provider_profiles` table empty** — 0 records despite 142 offers | MEDIUM | Req 47 | Needs |
| 8 | **Wallet coverage ~4.5%** — only 4 wallets for 89 users | MEDIUM | Req 41 | Account |
| 9 | **Homepage product display unclear for "100 products + See More"** — feed exists but pattern uncertain | MEDIUM | Req 36–37 | Home |
| 10 | **Medicine classification is boolean only** — `requires_prescription` (true/false) not OTC/Rx/Controlled | LOW | Req 30 | Pharmacy |
| 11 | **`courses` table lacks `is_published` column** — status handled differently | LOW | Req 41 | Learn |
| 12 | **`home_page_sections` uses `slug` not `section_key`** — schema naming inconsistency with documentation | LOW | N/A | Home |
| 13 | **No dedicated admin page for Lab management** — API-only, no Inertia admin page | LOW | Req 35 | Healthcare |
| 14 | **Prescription page has no title heading** — line 86 of Prescriptions.tsx has empty content where title should be | LOW | UI | Healthcare |

---

## 12. What IS Working Well

1. **37 modules** all structurally sound with entities, controllers, routes, and migrations.
2. **1,334 routes** all registered and functional.
3. **173 migrations** all run (0 pending) — database schema is complete.
4. **324 test files** covering Feature and Unit tests.
5. **All seeders idempotent** — full `db:seed` completes with zero errors.
6. **Healthcare module** is feature-rich: appointments, 3 consultation modes, availability engine with rules/exceptions, random assignment, aid/donation system, laboratory services, health content library, prescription management.
7. **Transportation module** has sophisticated fare estimation (haversine, surge, 5 tiers, 5 verticals), state machine booking, event trails, idempotency keys.
8. **RBAC** is comprehensively implemented (878 permission assignments, 39 roles, middleware gates throughout).
9. **Pharmacy module** has full marketplace (medicines CRUD, cart, orders, fulfillment pipeline, prescription upload, prescription oversight).
10. **Needs module** has complete workflow (request → offers → escrow → milestones → completion) with fraud detection, dispute arbitration, and cost guides.
11. **Learn module** has courses, lessons, enrollment, progress tracking, certificates with verification, playlists, social features (follow, comments, likes).
12. **TypeScript: 0 errors** — frontend is type-safe.
13. **Server runs successfully** on http://127.0.0.1:8000.

---

## 13. Documentation Requirements (Req 51 — 25 specific doc files)

The following required documentation files should be created/updated:

| # | Document | Status |
|---|----------|--------|
| 1 | Architecture overview | ✅ Exists in working memory |
| 2 | Requirement traceability matrix | This document |
| 3 | Gap analysis report | This document (§11) |
| 4 | Implementation roadmap | TBD (after START) |
| 5 | Competitor research — HOME | ✅ `docs/audit/HOME_RESEARCH_AND_AUDIT.md` |
| 6 | Competitor research — NEEDS | ✅ `docs/audit/NEEDS_RESEARCH_AND_AUDIT.md` |
| 7 | Competitor research — LEARN | ✅ `docs/audit/LEARN_RESEARCH_AND_AUDIT.md` |
| 8 | Competitor research — HEALTHCARE | ✅ `docs/audit/HEALTHCARE_RESEARCH_AND_AUDIT.md` |
| 9 | Competitor research — ACCOUNT | ✅ `docs/audit/ACCOUNT_RESEARCH_AND_AUDIT.md` |
| 10 | Competitor matrix | ✅ `docs/audit/COMPETITOR_RESEARCH_MATRIX.md` |
| 11 | Compliance review | ✅ `docs/audit/MASTER_PROMPT_COMPLIANCE_REVIEW.md` |
| 12 | System implementation audit | ✅ `docs/audit/SYSTEM_IMPLEMENTATION_AUDIT.md` |
| 13 | Feature completion matrix | ✅ `docs/audit/FEATURE_COMPLETION_MATRIX.md` |
| 14 | RBAC audit | ✅ `docs/audit/RBAC_AUDIT.md` |
| 15 | Request Your Need architecture | ✅ `docs/architecture/REQUEST_YOUR_NEED_ARCHITECTURE.md` |
| 16 | Flight Services implementation | ✅ `docs/flight-services/FLIGHT_SERVICES_IMPLEMENTATION.md` |
| 17 | Domain benchmarks | ✅ `DOMAIN_BENCHMARKS.md` |
| 18 | Flight systems benchmark | ✅ `FLIGHT_SYSTEMS_BENCHMARK.md` |
| 19 | Domain transaction matrix | ✅ `DOMAIN_TRANSACTION_MATRIX.md` |
| 20 | Implementation plan | ✅ `IMPLEMENTATION_PLAN.md` |
| 21 | End-to-end test evidence | ✅ `docs/testing/END_TO_END_TEST_EVIDENCE.md` |
| 22 | Session journal | ✅ `docs/implementation/SESSION_JOURNAL.md` |
| 23 | Current checkpoint | ✅ `CURRENT_CHECKPOINT.md` |
| 24 | Final 27-section report | TBD (after implementation) |
| 25 | This audit document | ✅ This file |

---

## 14. Implementation Roadmap (Post-START)

When the user types "START", the following work should be executed in phases:

### Phase A: Healthcare Fixes (Highest Priority)
1. Add `virtual_at_center` as 4th consultation mode (migration + enum updates + validation + frontend)
2. Add "Self Service" as a recognized consultation flow/mode
3. Rename `/healthcare/prescriptions` → `/healthcare/pharmaceutical-services` with 301 redirect
4. Update `Prescriptions.tsx` title from empty to "Pharmaceutical Services"
5. Add medicine `classification` column (OTC/Rx/Controlled) — migration + seeder update

### Phase B: Realtime Support System
6. Create `ShouldBroadcast` events for ticket messages and chat messages
7. Wire Reverb WebSocket server with Laravel Echo on frontend
8. Build Binance-style floating chat widget component (floating button → expandable panel)
9. Ensure no admin names are shown in chat (use "Support Agent" labels)
10. Persist ticket history in the widget

### Phase C: Shared Pricing Engine Integration
11. Integrate `PricingEngine` with `TransportPricingService` and `FareEstimator`
12. Integrate `PricingEngine` with Healthcare consultation fees
13. Integrate `PricingEngine` with `QuoteEstimator` for Needs

### Phase D: Data Coverage
14. Seed `need_provider_profiles` for all users who have need offers
15. Create wallets for all users (or auto-create on first transaction)
16. Verify homepage displays ~100 products with "See More" pattern

### Phase E: Testing & Documentation
17. Write tests for all new features
18. Update all documentation files
19. Generate the final 27-section report
20. Run full test suite and verify zero failures
