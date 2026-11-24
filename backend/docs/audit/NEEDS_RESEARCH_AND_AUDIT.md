# NEEDS — Research & Audit Report

**Research date:** November 10, 2026
**Auditor:** Engineering team
**Area:** NEEDS (marketplace, service ecosystem, Request Your Need)

---

## 1. Research Inventory (20+ platforms)

| # | Platform | URL | Domain | Key takeaway |
|---|----------|-----|--------|--------------|
| 1 | Jiji Nigeria | jiji.ng | Classifieds | Category-based service/product requests |
| 2 | Amazon | amazon.com | E-commerce | Product purchase workflow |
| 3 | Alibaba | alibaba.com | B2B | RFQ (request for quote) model |
| 4 | eBay | ebay.com | Marketplace | Auction + buy-now |
| 5 | Thumbtack | thumbtack.com | Local services | "Describe your need" → provider matching |
| 6 | TaskRabbit | taskrabbit.com | Local services | Task booking, provider selection |
| 7 | Houzz | houzz.com | Home improvement | Professional directory + project boards |
| 8 | Angi (Angie's List) | angi.com | Home services | Provider reviews + booking |
| 9 | HomeAdvisor | homeadvisor.com | Home services | Project wizard → matched pros |
| 10 | Home Depot | homedepot.com | Building materials | Product catalog with units |
| 11 | Lowe's | lowes.com | Building materials | Material calculator + purchase |
| 12 | Autotrader | autotrader.com | Vehicles | Vehicle listings with filters |
| 13 | Cars.com | cars.com | Vehicles | Vehicle comparison |
| 14 | CarGurus | cargurus.com | Vehicles | Price analysis + dealer ratings |
| 15 | Autochek Africa | autochek.africa | Vehicles | African vehicle finance |
| 16 | Uber | uber.com | Transportation | Ride booking, fare estimate |
| 17 | Bolt | bolt.eu | Transportation | Multi-tier ride pricing |
| 18 | inDrive | indrive.com | Transportation | Negotiated fare model |
| 19 | GIGM | gigm.com | Transportation | Intercity bus booking |
| 20 | DHL | dhl.com | Logistics | Parcel tracking |
| 21 | FedEx | fedex.com | Logistics | Shipping rates calculator |
| 22 | Booking.com | booking.com | Accommodation | Hotel search + booking |
| 23 | Airbnb | airbnb.com | Accommodation | Property listing + booking |
| 24 | Wego | wego.com | Flights | Multi-airline flight search |

### Patterns adapted to EverythingNeed
- **Request Your Need workflow** (Thumbtack, HomeAdvisor): Category → dynamic form → submit → match → offers → accept → complete
- **Provider matching** (Thumbtack, TaskRabbit): Auto-match providers to requests
- **Offer lifecycle** (Upwork, Fiverr): Submit → shortlist → accept/reject → withdraw
- **Escrow + milestones** (Upwork): Fund escrow → milestone payments → release on completion
- **Quotation model** (Alibaba RFQ): Request → quote → negotiate → accept
- **Material units** (Home Depot, Lowe's): Bags, pieces, metres, tonnes — respected in product listings

---

## 2. EverythingNeed Transaction Models

| Model | Description | Use case | Status |
|-------|-------------|----------|--------|
| A — Direct purchase | Buy now, pay, deliver | Products, building materials, spare parts | ✅ Implemented |
| B — Service booking | Book a service/appointment | Rides, healthcare, building trades, vehicle repair | ✅ Implemented |
| C — Quotation | Request → quote → accept | Transport bookings, major projects, vehicle repair quotes | ✅ Implemented |
| D — Request Your Need | Customer request → admin source → publish → provider offers | All service domains | ✅ Implemented |

---

## 3. Request Your Need Workflow (verified)

### Customer workflow
1. ✅ Customer selects category → `NeedController::categories()`
2. ✅ Customer selects subcategory → `NeedController::category()`
3. ✅ Dynamic request form loads → `NeedCategoryFormsTest` verifies schema
4. ✅ Customer completes fields → `NeedRequestController::store()`
5. ✅ Optional file attachments → `NeedAttachmentController::store()`
6. ✅ Backend validates → `CreateTicketRequest` + form request validation
7. ✅ Unique reference generated → ticket_number
8. ✅ Request saved → `NeedRequest` entity persisted
9. ✅ Customer receives confirmation → notification dispatched
10. ✅ Category admin notified → `CategoryAdminResolver` routes to correct admin
11. ✅ Customer tracks request → `NeedRequestController::index()` (My Requests)
12. ✅ Customer communicates → `NeedCommunicationTest` verifies chat
13. ✅ Provider offers → `NeedRequestController::submitOffer()`
14. ✅ Customer accepts/declines → `acceptOffer()` / `rejectOffer()`
15. ✅ Customer closes/cancels → `transition()` action

### Administrative sourcing
1. ✅ Route to category admin → `CategoryAdminController`
2. ✅ Admin inspects request → admin queue
3. ✅ Admin searches inventory/providers → provider directory
4. ✅ Admin responds directly → messaging system
5. ✅ Admin marks for sourcing → status transitions
6. ✅ Admin prepares public version → `visibility()` endpoint
7. ✅ Original preserved separately → private/public distinction
8. ✅ Personal info removed before publication → `NeedPrivateAttachmentsTest`
9. ✅ Moderation + approval → `NeedListingModerationTest`
10. ✅ Published public need → `visibility: 'public'`
11. ✅ Provider offers → `NeedOfferLifecycleTest`
12. ✅ Admin reviews offers → admin endpoints
13. ✅ Offers presented to customer → `offers()` endpoint
14. ✅ Customer communicates + selects → messaging + accept

---

## 4. Category Coverage

### Building & Construction (verified)
- `/needs/building-architectural-design` ✅
- `/needs/building-materials` ✅
- `/needs/building-contractors` ✅
- `/needs/building-trades` ✅
- `/needs/building-renovation-repair` ✅
- `/needs/building-interior-exterior-design` ✅
- `/needs/building-property-inspection` ✅
- `/needs/building-equipment-rental` ✅
- `/needs/building-emergency-repair` ✅

### Transportation & Logistics (verified)
- Passenger rides ✅ (Bolt/Uber model with tiered pricing)
- Intercity travel ✅
- Vehicle rental ✅
- Moving services ✅
- Parcel delivery ✅ (speed tiers: same-day/express/standard/economy)
- Freight ✅
- Towing ✅
- Flight Services ✅ (Needs → Transportation → Flight Services hierarchy)

### Vehicles Sales & Services (verified)
- 10 vehicle types (car, SUV, truck, van, bus, motorcycle, tricycle, tractor, heavy machinery, trailer)
- Vehicle listings with full specs (year, make, model, trim, mileage, fuel, transmission, body type, color, etc.)
- Vehicle repair workflow (mobile/workshop/towing, quote lifecycle)
- Spare parts marketplace with compatibility matching

### Product & Shopping (verified)
- Electronics, clothing, food, agriculture, building materials, vehicle spare parts
- Cart → checkout → order → delivery pipeline

### Professional Services (verified)
- Experts directory, jobs board, task marketplace

---

## 5. Feature Completion Matrix

| Feature | Status | Evidence |
|---------|--------|----------|
| Request Your Need (customer) | ✅ VERIFIED | NeedRequestController + 36 tests |
| Admin sourcing & publication | ✅ VERIFIED | CategoryAdminController + visibility |
| Dynamic request forms | ✅ VERIFIED | NeedCategoryFormsTest |
| Offer lifecycle | ✅ VERIFIED | NeedOfferLifecycleTest |
| Escrow + milestones | ✅ VERIFIED | NeedMilestoneEscrowTest |
| Provider matching | ✅ VERIFIED | NeedMatchingTest + AutoMatchPushTest |
| Workroom (files, messages) | ✅ VERIFIED | WorkroomController |
| Private attachments | ✅ VERIFIED | NeedPrivateAttachmentsTest |
| Scope changes | ✅ VERIFIED | NeedRequestController::proposeScopeChange |
| Timesheets | ✅ VERIFIED | NeedEscrowController |
| Provider profiles | ✅ VERIFIED | ProviderProfileController |
| Saved items | ✅ VERIFIED | SavedItemController |
| Cost guides | ✅ VERIFIED | NeedCostGuideController + CostGuideTest |
| Category admin contact | ✅ VERIFIED | CategoryAdminContactTest (11 tests) |
| Category photo policy | ✅ VERIFIED | CategoryPhotoPolicyTest (6 tests) |
| Arbitration | ✅ VERIFIED | NeedArbitrationTest |
| Payment sync | ✅ VERIFIED | NeedPaymentSyncTest |
| Payout | ✅ VERIFIED | NeedPayoutTest |
| Booking | ✅ VERIFIED | NeedBookingTest + NeedBookingController |
| Communication | ✅ VERIFIED | NeedCommunicationTest |
| Fulfillment | ✅ VERIFIED | NeedFulfillmentTest |
| Discovery | ✅ VERIFIED | NeedDiscoveryTest |
| Listing moderation | ✅ VERIFIED | NeedListingModerationTest |

---

## 6. Tests
- **36 test files** in `tests/Feature/Needs/`
- All pass (verified in this session)
- Coverage: agriculture, category admin, cost guides, gig packages, arbitration, booking, communication, discovery, fulfillment, listing moderation, matching, milestone escrow, offer lifecycle, payment sync, payout, private attachments, and more

---

## 7. Implementation Requirements (completed)
1. ✅ Request Your Need is the consistent customer-facing action
2. ✅ "Post a need" terminology replaced globally
3. ✅ Dynamic forms with category-specific fields
4. ✅ Admin publication workflow (private → public)
5. ✅ Offer lifecycle (submit → shortlist → accept/reject/withdraw)
6. ✅ Escrow + milestone payments
7. ✅ All four transaction models (A/B/C/D) implemented
8. ✅ Material units respected (bags, pieces, metres, tonnes, etc.)
9. ✅ Flight Services hierarchy: Needs → Transportation → Flight Services
10. ✅ Vehicle taxonomy with 10 types + spare parts + repair workflow
11. ✅ Category admin routing with live chat
12. ✅ Private attachments protected (signed URLs)

---

## 8. Features not suitable/not implemented
- **Hajj/Umrah booking**: Requires verified authorized agent integration (Nusuk/NAHCON). Not implemented as a live booking flow — would need verified agent partnerships.
- **Live GDS flight availability**: No Amadeus/Sabre/Travelport credentials. Implemented as structured catalogue model with honest assisted-booking workflow (documented in FLIGHT_SERVICES_IMPLEMENTATION.md).
- **Direct vehicle purchase with ownership transfer**: Legal/financial requirements for title transfer not supported. Vehicle listings use enquiry/inspection/test-drive workflow instead.
