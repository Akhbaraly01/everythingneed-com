# Flight Services Implementation

**Date:** 2026-11-10  
**Module:** `Modules/Rides`  
**Hierarchy:** Needs → Transportation → Flight Services

---

## 1. Overview

Flight Services is a complete airline retailing vertical within the EverythingNeed platform. It provides a structured, expandable flight catalogue with search, booking, seat selection, fare families, ancillaries, fare calendar, price alerts, status tracking, check-in, boarding pass generation, loyalty programme, and admin management — all without fabricating live GDS availability.

The implementation draws from research of 20 leading flight systems (OTA aggregators, airline direct systems, GDS/API standards) documented in `FLIGHT_SYSTEMS_BENCHMARK.md`. Sixteen feature clusters are implemented; six are roadmap items.

---

## 2. Data Architecture

### 2.1 Entities (16 domain tables)

| Entity | Table | Purpose |
|---|---|---|
| Airport | `airports` | Airport reference data (IATA, ICAO, coordinates, timezone) |
| Airline | `airlines` | Airline reference data (alliance, loyalty, baggage policy) |
| Flight | `flights` | Scheduled flight services (route, times, days, pricing) |
| FlightFare | `flight_fares` | Fare families per flight (Basic, Standard, Flex, Premium, Business, First) |
| FlightSeat | `flight_seats` | Individual seat inventory with type and status |
| FlightAncillary | `flight_ancillaries` | Add-on products (baggage, meals, lounge, insurance, wifi, etc.) |
| FlightOrder | `flight_orders` | Booking record with PNR |
| FlightOrderSegment | `flight_order_segments` | Multi-segment booking legs |
| FlightPassenger | `flight_passengers` | Passenger details per booking |
| FlightOrderAncillary | `flight_order_ancillaries` | Ancillary purchases per booking |
| FlightPriceHistory | `flight_price_history` | 45-day fare calendar data |
| FlightStatusUpdate | `flight_status_updates` | Real-time status (scheduled, delayed, boarding, departed, arrived) |
| FlightPriceAlert | `flight_price_alerts` | User price watch subscriptions |
| FlightLoyaltyAccount | `flight_loyalty_accounts` | Frequent-flyer programme membership |
| FlightLoyaltyTransaction | `flight_loyalty_transactions` | Miles earn/redeem ledger |
| FlightRefund | `flight_refunds` | Refund processing records |
| FlightWaitlist | `flight_waitlists` | Waitlist for sold-out flights |

### 2.2 Airport Catalogue

**70 airports** seeded across 8 regions:

| Region | Count | Key IATA Codes |
|---|---|---|
| Nigeria | 18 | LOS, ABV, KAN, PHC, ENU, CBQ, MIU, SKO, YOL, QOW, BCU, IBA, BNI, PHB, JKR, KMF, MXX, MXJ |
| Middle East | 8 | JED, RUH, MED, DXB, AUH, DOH, IST, MCT |
| South & SE Asia | 7 | BOM, DEL, BLR, MAA, SIN, BKK, CGK |
| East Asia | 8 | PEK, PVG, CAN, HKG, NRT, HND, KIX, ICN |
| Europe | 10 | LHR, LGW, MAN, CDG, AMS, FRA, MUC, FCO, MAD, BCN |
| North America | 9 | JFK, EWR, IAD, ATL, ORD, LAX, SFO, YYZ, YVR |
| Africa (non-Nigerian) | 8 | ACC, ADD, CAI, CMN, CPT, JNB, KGL, DKR, EBB, NBO |
| South America & Oceania | 2 | GRU, SYD |

All airports include: IATA code (unique), ICAO code, name, city, country, country code, timezone, latitude, longitude, nearby group, terminals array, is_active flag.

### 2.3 Airline Catalogue

**26 airlines** seeded including:
- EverythingAir (EA) — platform's own airline
- Major carriers: BA, AF, KL, LH, EK, QR, SQ, CX, NH, QF, ET, KQ
- Low-cost: FR (Ryanair), U2 (easyJet)
- Additional: TK, CA, KE, IB, AT, SA, AC, UA

Each airline includes: IATA/ICAO codes, alliance, loyalty programme, baggage policy, rating, is_low_cost flag.

### 2.4 Flight Schedule

**106 flight definitions** covering:
- Nigerian domestic (22 routes): LOS↔ABV, LOS↔PHC, ABV↔KAN, LOS↔ENU, etc.
- Nigeria ↔ West Africa (4 routes): LOS↔ACC, LOS↔DKR
- Nigeria ↔ East Africa (4 routes): LOS↔ADD, LOS↔NBO
- Nigeria ↔ Southern Africa (4 routes): LOS↔JNB, ABV↔JNB
- Nigeria ↔ Middle East (6 routes): LOS↔DXB, ABV↔DOH, LOS↔JED
- Nigeria ↔ Europe (6 routes): LOS↔LHR, LOS↔CDG, ABV↔FRA
- Nigeria ↔ North America (2 routes): LOS↔JFK
- International inter-hub (54 routes): DXB↔AUH, DOH↔MCT, IST↔DXB, SIN↔BKK, etc.

Each flight includes: flight number, airline, origin/destination codes + airport IDs, departure/arrival times, duration, base price, seats total/available, days of week, aircraft type, registration, terminal, gate, baggage belt, cabin classes, amenities, alliance, operated_by, carbon footprint, on-time percentage, taxes, refund/change policy, miles earn rate, valid period, distance.

---

## 3. API Endpoints

### 3.1 Public Search API (`/api/flight-services`)

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/flight-services/airports` | List/search airports |
| GET | `/api/flight-services/airlines` | List airlines |
| GET | `/api/flight-services/flights` | Search flights (origin, destination, date, cabin) |
| GET | `/api/flight-services/flights/{id}` | Flight detail with fares, seats, ancillaries |
| GET | `/api/flight-services/flights/{id}/seat-map` | Seat map for a flight |
| GET | `/api/flight-services/flight-status` | Flight status by number/date |
| GET | `/api/flights` | Legacy search endpoint |
| GET | `/api/flights/{id}` | Legacy detail endpoint |

### 3.2 Authenticated Booking API

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/flight-services/flights/{id}/book` | Create booking with passengers, fares, ancillaries |

### 3.3 Admin API (requires `rides.flights.manage` permission)

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/admin/flight-services/flights` | List all flights (including inactive) |
| POST | `/admin/flight-services/flights` | Create flight |
| PUT | `/admin/flight-services/flights/{id}` | Update flight |
| DELETE | `/admin/flight-services/flights/{id}` | Delete flight (soft) |
| POST | `/admin/flight-services/flights/{id}/fares` | Add fare family |
| POST | `/admin/flight-services/flights/{id}/seats/generate` | Generate seat map |
| POST | `/admin/flight-services/flights/{id}/status` | Update flight status |
| POST | `/admin/flight-services/airports` | Create airport |
| POST | `/admin/flight-services/airlines` | Create airline |

---

## 4. Frontend Pages (14 Pages)

| Page | Route | Purpose |
|---|---|---|
| Search | `/flights` | Flight search with origin/destination/date/cabin |
| Results | `/flights/results` | Search results with filters and sorting |
| Show | `/flights/{id}` | Flight detail with fares, seat map, ancillaries |
| Checkout | `/flights/book/{flight}` | Booking checkout with passenger details |
| Confirmation | `/flights/confirmation/{booking}` | Booking confirmation with PNR |
| CheckIn | `/flights/check-in` | Online check-in with seat selection |
| BoardingPass | `/flights/boarding-pass/{pnr}` | BCBP-format boarding pass |
| ManageBooking | `/flights/manage` | Manage existing bookings (changes, extras) |
| Status | `/flights/status` | Real-time flight status tracker |
| FareCalendar | `/flights/calendar` | 45-day fare calendar |
| PriceAlerts | `/flights/alerts` | Price alert subscriptions |
| MyTrips | `/flights/my-trips` | User's upcoming and past trips |
| MyBookings | `/bookings` | All bookings (flights + hotels) |
| Loyalty | `/flights/loyalty` | Frequent-flyer dashboard |

### FlightShell Component

`resources/js/components/flights/FlightShell.tsx` provides the shared layout with:
- Navigation tabs (Search, Status, Calendar, Manage, Check-in, Alerts, My Trips, Loyalty)
- "Request Your Need" CTA for custom itineraries
- Responsive header with mobile menu

---

## 5. Feature Clusters (Implemented)

| # | Cluster | Status | Detail |
|---|---|---|---|
| 1 | Flight Search | COMPLETE | Multi-criteria search (origin, destination, date, cabin, stops) |
| 2 | Fare Families | COMPLETE | 6 fare families per flight (Basic → First) with distinct pricing, baggage, amenities |
| 3 | Seat Map | COMPLETE | 72 seats per flight (12 rows × 6 columns), types (window, aisle, middle, extra legroom) |
| 4 | Ancillaries | COMPLETE | 19 ancillary types (baggage, meals, lounge, insurance, wifi, priority, fast track, transfer, hotel, car, pet, sports, carbon offset, donation) |
| 5 | Booking Flow | COMPLETE | Search → Select → Passengers → Extras → Payment → PNR → Confirmation |
| 6 | PNR Generation | COMPLETE | 6-character alphanumeric PNR per booking |
| 7 | Fare Calendar | COMPLETE | 45-day price history per route with weekend/lead-time adjustments |
| 8 | Price Alerts | COMPLETE | User subscribes to route price drops |
| 9 | Flight Status | COMPLETE | Real-time status updates (scheduled, delayed, cancelled, boarding, departed, arrived) |
| 10 | Online Check-in | COMPLETE | Seat selection during check-in, boarding pass generation |
| 11 | Boarding Pass (BCBP) | COMPLETE | IATA BCBP-format barcode |
| 12 | Manage Booking | COMPLETE | View/modify bookings, add extras, change seats |
| 13 | Loyalty Programme | COMPLETE | Miles earn/redeem, tier tracking |
| 14 | Refund Processing | COMPLETE | Refund records with reason and amount |
| 15 | Waitlist | COMPLETE | Waitlist for sold-out flights |
| 16 | Admin Management | COMPLETE | Full CRUD for flights, airports, airlines, fares, seats, status |

### Roadmap Features (6)

| # | Cluster | Status | Detail |
|---|---|---|---|
| 17 | NDC Integration | Roadmap | IATA New Distribution Capability XML API |
| 18 | ONE Order | Roadmap | IATA ONE Order model (order-based vs PNR/ticket) |
| 19 | GDS Live Connectivity | Roadmap | Amadeus/Sabre/Travelport live availability |
| 20 | Multi-city Search | Roadmap | Complex multi-leg itinerary search engine |
| 21 | Codeshare Display | Roadmap | Show codeshare partners in results |
| 22 | B2B Agency Portal | Roadmap | Travel agent booking portal with commission |

---

## 6. No Fabricated Availability

The system is explicitly designed as a structured catalogue, not a live GDS:

1. **Flight data** is seed-generated with realistic schedules, not live API data
2. **Seat availability** is tracked in the database, not fetched from external systems
3. **Status updates** are seeded/manually managed, not from real-time feeds
4. **Pricing** follows deterministic algorithms (weekend premium, lead-time discount), not dynamic GDS pricing
5. **No claim** of real-time availability is made anywhere in the UI

When a user's search yields no results, the "Request Your Need" CTA is prominently displayed, directing them to submit a custom flight request that a category admin will handle.

---

## 7. Hierarchy

```
Needs (root)
└── Transportation (parent category)
    └── Flight Services (child category, slug: flight-services)
```

- **Backend:** `TransportationTaxonomyBridgeSeeder` sets `flight-services.parent_id = transportation.id`
- **Routes:** `/needs/flight-services` (category page), `/flights` (booking UI)
- **Navigation:** Transportation Index lists Flight Services as a subcategory
- **Home page:** Transportation rail links to `/flights`
- **Request Your Need:** `/needs/request?category=flight-services`

---

## 8. Test Coverage

| Test File | Scope |
|---|---|
| `tests/Feature/Rides/FlightServicesTest.php` | Airport/airline/flight CRUD, search, filtering, detail |
| `tests/Feature/Rides/FlightBookingTest.php` | End-to-end booking, PNR generation, passenger creation |
| `tests/Feature/Bookings/HotelAndFlightBookingTest.php` | Combined hotel + flight booking scenarios |

---

## 9. Seed Data Summary

| Data Point | Count |
|---|---|
| Airports | 70 |
| Airlines | 26 |
| Flight definitions | 106 |
| Fare families per flight | 6 |
| Seats per flight | 72 |
| Ancillary types | 19 |
| Fare calendar days per route | 45 |
| Need items (flight-services) | 10 |
| Need requests (flight-services) | 3 |

**Seeder:** `database/seeders/FlightServicesSeeder.php` (idempotent — safe to run repeatedly)
