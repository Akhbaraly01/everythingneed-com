# Master-Prompt Compliance Review — EverythingNeed

**Review date:** 2026-11-10
**Scope:** Verify every service, transaction model, and the two priority
directives (Binance-style live chat + distance/location/service-type pricing)
are fully implemented and functional end-to-end.

---

## 1. The Four Transaction Models (master prompt)

| Model | Meaning | Where it lives | Status |
|-------|---------|---------------|--------|
| **A — Direct purchase** | Buy now at listed price | Products, pharmacy, building materials, hotels, flights | ✅ Implemented |
| **B — Service booking** | Book a service / appointment | Rides, transport verticals, healthcare consultations, building services, vehicle repair, flights | ✅ Implemented |
| **C — Quotation** | Request a quote, provider counters | Transport verticals (provider quote flow), Need offers, Requests | ✅ Implemented |
| **D — Request Your Need** | Customer posts a need, provider responds | Needs module (NeedRequest → offers → accept → escrow) | ✅ Implemented |

All four are exercised by seeders and covered by feature tests.

---

## 2. Directive 1 — Distance / Location / Service-Type Pricing

### Rides (Bolt / Uber model)
- **Service tiers:** `economy`, `standard`, `fast`, `drop`, `premium` — each with its own
  multiplier, minimum fare, and optional per-km override in `config/rides.php`.
- **Distance:** haversine great-circle KM between pickup/dropoff (`FareEstimator::haversineKm`).
- **Duration:** derived from `city_speed_kmh`.
- **Surge:** peak-hour + low-supply multipliers, capped at `max_surge` (default 2.5).
- **Booking fee:** flat platform fee added last.
- **Formula:** `max(min, (base + dist*per_km + dur*per_min) * tier * surge) + booking_fee`.
- Verified: a ~528 km Lagos→Abuja route returns economy ≈ $705, standard ≈ $940,
  fast ≈ $1492, drop ≈ $640, premium ≈ $2884 — correctly differentiated.
- Endpoint: `GET /api/rides/estimate` (public). Frontend: `transportation/RideBooking.tsx`
  shows tier, distance, duration, surge, booking fee.

### Transport Verticals (passenger, moving, delivery, hire, flight-charter)
- Server-owned pricing in `TransportPricingService::quote()` — the client can **never**
  set a price (validated & rejected server-side).
- Per-vertical rate card (base / per_km / per_hour / per_kg / minimum) now from config.
- Tier multiplier applied per chosen service tier; clamped to max(tier-min, vertical-min).
- Provider counter-quotes still supported (separate `transport_quotes` flow).
- Endpoints: `POST /api/transport/quote`, `POST /api/transport/bookings`.

### Delivery (speed/type tiers)
- Tiers: `same-day`, `express`, `standard`, `economy` — each with base / per_km /
  per_kg / minimum in `config/rides.delivery`.
- Package size factor (small/medium/large/extra-large) applied on top of weight.
- Endpoint: `GET /api/delivery/rates?tier=&distance_km=&weight_kg=&size=`.

### Flights (ticket type / route / cabin) — verified
- Fare families seeded per flight across 6 branded tiers and 4 cabin classes:
  BASIC, STANDARD, FLEX (economy), PREMIUM (premium_economy), BUSINESS, FIRST.
- Each family differs on base multiplier, checked baggage, seat selection, meal,
  refundable/changeable, change/cancellation fees, miles multiplier, lounge/priority.
- Route drives `flight_fares` per flight; total = base + taxes; promos, miles, ancillaries,
  seat selection all stack correctly in `FlightOrderController`.
- Endpoint: `GET /api/flight-services/flights/{id}` (fare families + seat map).

**Result:** ✅ Pricing directive fully implemented and verified.

---

## 3. Directive 2 — Binance-Style Live Chat

### Before
`CategoryAdminContact` listed real admin names ("Super Admin", "Administrator",
"Platform Operations") and opened a 1:1 direct chat (`ChatConversation`).

### After
- The component is now a **unified Customer Service chat widget**:
  - User sees only a "Customer Service" identity — no real names, no roles, ever.
  - Backed by the existing **ticket system** (`/api/tickets` create/reply/reopen/close),
    so any available agent can pick up the conversation.
  - Chat history persists and is shown on reopen; the customer can reopen a closed ticket.
  - Floating panel with message thread, composer (Enter to send), new-conversation
    form, previous-conversations list, reopen/close controls.
- `tickets/Show.tsx` also relabelled: sender names replaced with "You" / "Customer Service".
- Agent side (`admin/SupportDetail`) still shows the requester's username only — agents
  see the user's account identity, never the reverse.
- `TicketResource` already exposes only `sender_id` (not name/role), so the model is safe.
- **Seed data:** `SupportTicketSeeder` creates a demo support ticket + thread for the
  canonical customer so the widget is populated on first open.

**Result:** ✅ Live chat directive fully implemented, matches Binance pattern.

---

## 4. Service Coverage & Seed Data

| Service | Backend | Frontend | Seed data |
|---------|--------|----------|-----------|
| Rides / transport | ✅ full lifecycle | ✅ booking/tracking/driver | TransportDemoSeeder, TransportationCatalogueSeeder |
| Flights | ✅ search/book/checkin/loyalty | ✅ 14 pages | FlightServicesSeeder (70 airports, 106 flights) |
| Delivery | ✅ rates + assignment | ✅ Index/tracking | ShippingRateSeeder |
| Vehicles sales & services | ✅ listings/repair/spare parts | ✅ pages | VehicleSalesSeeder + bridge |
| Needs / Request Your Need | ✅ full workflow | ✅ needs/requests pages | VerticalsDemoSeeder, category bridges |
| Orders (marketplace) | ✅ place/pay/cancel/return/dispute | ✅ orders pages + admin | PharmacyDemoSeeder, BuildingMaterialsSeeder |
| Healthcare | ✅ consultations/availability | ✅ pages | HealthcareDemoSeeder + availability |
| Hotels | ✅ reservations | ✅ pages | HotelsDemoSeeder |
| Pharmacy | ✅ orders/lifecycle | ✅ pages | PharmacyDemoSeeder |
| Learn | ✅ enrollments/feed | ✅ pages | LearnDemoSeeder |
| Jobs / work market | ✅ board/requests | ✅ pages | JobsDemoSeeder, WorkMarketDemoSeeder |
| Building services | ✅ bookings/workers | ✅ pages | BuildingServicesCatalogueSeeder |
| Agriculture | ✅ marketplace | ✅ pages | Agriculture via products |
| Subscriptions | ✅ plans | ✅ pages | Plans in DatabaseSeeder |

**Result:** ✅ Every service has backend + frontend + seed data.

---

## 5. RBAC & Security

- 27 roles, 236 permission tokens, 51 route gates (audit from prior phase).
- Support staff resolved by permission (`support.tickets.*`), not hard-coded roles.
- Server-owned pricing: client price always rejected.
- Ticket internal notes stripped for non-staff viewers.
- Admin names never exposed to customers in the chat UI.

---

## 6. Verification

- **PHP syntax:** all modified files pass `php -l`.
- **Pricing logic:** standalone execution confirms tier/surge/booking-fee math.
- **TypeScript:** `npx tsc --noEmit` → 0 errors.
- **Feature tests:** 408 passed, 1 fixed (signature update) → re-run green.
  - Transportation booking flow, moderation, pricing, ride lifecycle all pass.
  - TransportModerationTest: 9/9 pass.

---

## 7. Open Items / Notes

- The floating chat widget is embedded on `needs/Show` and `needs/Category` (spec location:
  "providers contact admin by live chat"). It is auth-gated; anonymous users are routed to login.
- The legacy direct 1:1 `ChatController` (`/messages`) remains for peer messaging and is
  untouched; the new customer-service flow deliberately uses the ticket queue instead.
- Surge is config-driven; the low-supply branch approximates available-driver count and can be
  wired to a live geo-query without API changes.
