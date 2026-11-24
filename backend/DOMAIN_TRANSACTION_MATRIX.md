# Domain Transaction Matrix — EverythingNeed

Statuses per spec §16 acceptance: every service inventoried, correct transaction model assigned, workflows exist.

| Domain | Service / Subdomain | Transaction Model | Customer Workflow Implemented | Backend API | Frontend Pages | Tests | Status |
|--------|---------------------|-------------------|------------------------------|-------------|----------------|-------|--------|
| Needs | Request Your Need (all categories) | Model D — Request Your Need | Dynamic form, schema-driven category questions, drafts, invite-only, uploads, offers, messaging, workroom files | POST /api/need-requests, offers, pay, progress, workroom files | needs/Request, Show, Providers, MyNeeds, my/* | 172/172 | VERIFIED |
| Needs | Category browse | Discovery | Browse categories + subcategories, open requests, published items | GET /api/need-categories, /need-items, /need-estimates | needs/Index, Category | 172/172 | VERIFIED |
| Building Services | Workers directory | Model B — Direct service booking | Search, trade filter, provider cards, book via /building-services/book?worker={id} | GET /api/building-services/workers?type=, POST /api/building-services/book | building-services/Workers | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Trades | Model B | Trade dropdown (server type= filter), book | GET /api/building-services/workers?type= | building-services/Trades | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Renovation & Repair | Model B / Model C | Filter to renovation trades, book or quote | GET /api/building-services/workers | building-services/Renovation | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Interior & Exterior | Model B | Filter to finishing trades, book | GET /api/building-services/workers | building-services/InteriorExterior | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Property Inspection | Model B — Inspection booking | Filter to inspector/architect, book | GET /api/building-services/workers | building-services/PropertyInspection | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Materials catalogue | Model A — Direct product purchase | Search, filter, add to cart (POST /api/cart/items) | GET /api/products?category=building-materials | building-services/Materials | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Equipment rental | Model B — Rental booking | Availability-based reservation, dates, deposit | GET /api/building-services/equipment, POST /rent | building-services/EquipmentRental | — | IMPLEMENTED — UNVERIFIED |
| Building Services | Admin workers/bookings | Admin oversight | Approve/reject workers, manage bookings | GET/PUT /api/building-services/admin/* | admin/building-services/{Workers,Bookings} | — | IMPLEMENTED — UNVERIFIED |
| Transportation | 5 lanes (passenger, moving, delivery, hire, freight) | Model B / Model C | Server-computed quote, quote accept/decline, start/complete/cancel, tracking | /api/transport/* (quote, bookings, quotes/*) | transportation/Index, RideBooking, RideTracking | 40/40 | VERIFIED |
| Flights | Search & booking (legacy) | Model B — assisted booking | Search origin/destination/date/price, passenger details, seat lock, confirmation, e-ticket | GET /api/flights, POST /api/flights/{id}/book | flights/Search, Show, Confirmation, MyBookings | 5/5 | VERIFIED |
| Flights | Modern Flight Services domain | Model B — flight retailing/booking | Airport/airline autocomplete, multi-city/flexible search, fare families, seat map, ancillaries, fare calendar, price insights/alerts, price history, flight status, PNR orders, check-in, boarding passes (BCBP), cancellations/refunds, waitlists, loyalty/miles | GET/POST /api/flight-services/* | flights/Search, Results, Show, Checkout, MyTrips, ManageBooking, CheckIn, BoardingPass, PriceAlerts, Loyalty, FareCalendar, Status | 14/14 (Rides flight suites) | VERIFIED |
| Needs | Category-admin contact | Model D support | Category-admin resolution (exact > ancestor > platform), public contact options, live-chat to admin, Request Your Need link | GET /api/need-categories/{slug}/admins; admin assign/list/remove | needs/Category, needs/Show, components/needs/CategoryAdminContact | 11/11 | VERIFIED |
| Needs | Category photo policy | Model D support | Per-category `requires_image`; enforced on submit + draft→submit; client guard + required badge | POST /api/need-requests | needs/Request | 6/6 | VERIFIED |
| Vehicles | Marketplace (taxonomy browse) | Model A (assisted-sale/enquiry) | Browse by vehicle type (car, truck, motorcycle, tractor, bus, heavy machinery, etc.), search/filter/sort, details, gallery | GET /api/vehicles, GET /api/vehicles/{id}, GET /api/vehicle-types | vehicles/Index (vehicle type browse cards), Show | — | EXPANDED — UNVERIFIED |
| Vehicles | Enquiries | Model D (assisted) | Enquiry types (general/price/inspection/purchase), vendor/admin response | POST /api/vehicle-enquiries | vehicles/Enquiry | — | IMPLEMENTED — UNVERIFIED |
| Vehicles | Inspection booking | Model B | Schedule inspection (date, time, location, notes) | POST /api/vehicle-inspections | vehicles/InspectionBooking | — | IMPLEMENTED — UNVERIFIED |
| Vehicles | Repair & maintenance | Model B — booking/quote workflow | Service type (14 types), issue, location, mobile/workshop/towing, images; provider quotes; customer accepts quote; admin assigns provider | POST /api/vehicle-repairs, POST /api/vehicle-repairs/{id}/quote, POST /api/vehicle-repairs/{id}/accept-quote | vehicles/RepairBooking (location type selector) | — | EXPANDED — UNVERIFIED |
| Vehicles | Spare parts marketplace | Model A — Direct product purchase | Search, filter (category/condition/brand/make/price), stock badges, add-to-cart | GET /api/vehicle-spare-parts, GET /api/vehicle-spare-parts/{id} | vehicles/SpareParts | — | NEW — UNVERIFIED |
| Vehicles | Admin (vehicles/spare parts/enquiries/inspections/repairs) | Admin oversight | Approve/reject listings & spare parts, manage enquiries/inspections/repairs, assign repair providers | PUT /api/admin/vehicles/{id}/approve|reject, /admin/vehicle-spare-parts/*, /admin/vehicle-repairs/{id}/assign | admin/vehicles/{Index,Enquiries,Inspections,Repairs} | — | EXPANDED — UNVERIFIED |
| Payments / Checkout | Payment & orders | Model A / B | Charge, payment methods, refunds, order records | POST /api/payments/charge, checkout | — | 86/86 | VERIFIED |

Transaction model rules honoured per spec:
- Direct purchase (Model A) for materials/cart and spare parts; vehicles use assisted enquiry (no fake purchase).
- Service booking (Model B) for trades, transport, flights, repairs, inspections — availability checked server-side, no double-sell.
- Quotation (Model C) for renovation/contract-scale work — quote accept/decline lifecycle in transport and repairs.
- Request Your Need (Model D) shared across all domains, category-admin routed, with CTAs on all vehicle pages.
- No fabricated reviews, ratings, confirmed availability, tickets, or payments.

Vehicle taxonomy per spec:
- Extensible taxonomy covering: Cars, SUVs, Trucks/Lorries, Vans, Buses, Motorcycles, Tricycles, Tractors/Agricultural, Heavy Machinery, Trailers.
- Dynamic: administrators can add vehicle types, brands, models via `vehicle_types` taxonomy table without modifying frontend code.
- Spare parts support vehicle compatibility (makes, models, years, vehicle types).
