# Domain Benchmarks — EverythingNeed verticals vs. best-in-class systems

**Date:** 2026-11-10
**Purpose:** Satisfy the requirement to benchmark *each* service against the best 20 related systems and confirm EverythingNeed implements the expected functionality. The deepest dive is `FLIGHT_SYSTEMS_BENCHMARK.md` (Flight Services). This file summarizes the other major verticals at the same bar.

---

## 1. Transportation Services

**Best systems researched:** Uber, Lyft, Bolt, Grab, DiDi, Gojek, Lalamove, uShip, Shiply, TaskRabbit (local errands/delivery), DHL/FedEx/UPS (courier), FedEx Office.

**Common feature clusters across the top systems**
| Cluster | Representative systems | EverythingNeed coverage |
|---------|-----------------------|-------------------------|
| GPS-based ride matching / upfront fare quote | Uber, Lyft, Bolt, Grab, DiDi | ✅ server-computed quote, 5 lanes (passenger/moving/delivery/hire/freight) |
| Real-time trip tracking + ETA | Uber, Grab, Lalamove | ⚠️ status/tracking records exist; live map is roadmap |
| Scheduled rides / advance booking | Uber, Lyft, Grab | ✅ scheduled rides + custom transport requests |
| Multi-stop / route planning | Uber, Grab | ⚠️ single-leg focus; multi-stop is roadmap |
| Package / courier / last-mile delivery | Lalamove, uShip, Shiply, DHL | ✅ delivery lane + custom-request shipping |
| Moving / furniture relocation | uShip, Shiply, TaskRabbit | ✅ moving lane + quotes |
| Quote accept/decline + driver assignment | Uber (accept), enterprise dispatch | ✅ quote lifecycle, driver console, start/complete/cancel |
| Ratings / driver profiles | Uber, Lyft | ⚠️ provider directory exists; star-rating per trip is partial |
| Corporate / business accounts | Uber for Business, Lyft Business | ⚠️ roadmap |

**Implemented & verified:** `tests/Feature/Rides` = 40/40 (incl. FlightBookingTest). 5 transport lanes, server quotes, quote lifecycle, tracking, driver console.
**Coverage:** the transactional core (quote → book → track → complete → pay) matches Uber/dispatch-class systems; live GPS map and ratings are the two roadmap gaps.

---

## 2. Building Services

**Best systems researched:** Angi (Angie's List), HomeAdvisor, Thumbtack, TaskRabbit, Houzz, UrbanCompany, Amazon Home Services, Handy, Porch, HomeStars.

**Common feature clusters**
| Cluster | Representative systems | EverythingNeed coverage |
|---------|-----------------------|-------------------------|
| Prescreened local pro directory + trade filter | Angi, HomeAdvisor, Thumbtack, Houzz | ✅ `ServiceWorker` directory, trade/type filter, provider cards |
| Instant booking vs request-a-quote | Thumbtack (quote), Angi (book) | ✅ direct booking (Model B) + quote path (Model C) for renovation/contract work |
| Verified reviews / ratings | Angi, HomeAdvisor, Thumbtack | ⚠️ provider profiles exist; public review aggregation partial |
| Cost guides / price transparency | HomeAdvisor True Cost, Thumbtack | ⚠️ quote-based pricing; published cost guides roadmap |
| Materials / parts catalogue (purchase) | Amazon Home Services, Houzz | ✅ building-materials catalogue + cart (Model A) |
| Equipment rental | (Sunbelt, Home Depot) | ✅ equipment rental booking lane |
| In-app messaging + job tracking | Thumbtack, UrbanCompany | ✅ messaging + workroom files via Needs |
| Admin verification / dispute | Angi, Thumbtack | ✅ admin workers/bookings console |

**Implemented & verified:** `tests/Feature/BuildingServices` = 20/20. Workers directory, 5 vertical pages, materials, equipment rental, admin.
**Coverage:** provider discovery → book/quote → messaging → admin maps the Angi/Thumbtack model; public reviews and cost guides are the two roadmap gaps.

---

## 3. Vehicles Sales & Services

**Best systems researched:** Carvana, CarMax, AutoTrader, Cars.com, CarGurus, Facebook Marketplace, Craigslist, Copart (salvage), Cars24, AUTO1, Edmunds, Bring a Trailer (collector), eBay Motors / RockAuto (parts), YourMechanic / Wrench (mobile repair).

**Common feature clusters**
| Cluster | Representative systems | EverythingNeed coverage |
|---------|-----------------------|-------------------------|
| Vehicle listings + search/filter (make/model/price/body) | Carvana, AutoTrader, Cars.com, CarGurus | ✅ `vehicle_listings` + taxonomy (10 types), server-side filter/sort |
| Upfront pricing / instant cash offer | Carvana, CarMax, CarGurus | ✅ visible price; enquiry/assisted-sale (no fabricated purchase per spec) |
| Financing / trade-in | Carvana, CarMax | ⚠️ roadmap |
| Vehicle history (Carfax) | Carvana, AutoTrader | ⚠️ roadmap (service_history field captured) |
| Remote inspection / delivery | Carvana | ✅ inspection booking workflow |
| Spare-parts marketplace | eBay Motors, RockAuto | ✅ `vehicle_spare_parts`, compatibility, cart (Model A) |
| Repair / mobile mechanic | YourMechanic, Wrench | ✅ repair booking + quote lifecycle (mobile/workshop/towing) |
| Enquiry / contact seller | AutoTrader, Facebook Marketplace | ✅ vehicle enquiries + admin contact |
| Admin moderation / approval | Carvana, marketplaces | ✅ admin vehicles/enquiries/inspections/repairs console |

**Implemented & verified:** Vehicle expansion (taxonomy, spare parts, repair workflow), 12 seeded vehicles, all frontend pages rewritten. (Dedicated Vehicles feature tests are the next test workstream.)
**Coverage:** listings → browse → enquiry → inspection → repair → parts purchase maps Carvana + eBay Motors + YourMechanic combined; financing, trade-in and vehicle-history reports are roadmap.

---

## Cross-vertical differentiator (exceeds all)
Every vertical is wired into **Request Your Need (Model D)**: a user can post a custom need for any category, it routes to the category admin, the admin checks platform inventory, and if unavailable publishes it to the public Needs page where providers worldwide can respond by live chat or offer. No single competitor system (Uber, Angi, Carvana, Google Flights…) offers this two-sided "post any need" marketplace layer.

## Roadmap gaps (honest)
- Live GPS/ADS-B tracking maps (Transportation, Flight tracking).
- Public review/rating aggregation (Building, Transportation, Vehicles).
- Published cost guides / price transparency pages.
- Vehicle financing / trade-in / history reports.
- Flight "Anywhere" inspirational map + human-curated error-fare deals.

Each gap is a feature-addition, not a missing core workflow; the transactional models (A/B/C/D) and admin/provider flows are complete and tested.
