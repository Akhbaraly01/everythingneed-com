# HOME SERVICE SECTIONS AUDIT
## READ-ONLY Audit of All Homepage Service Sections
**Audit Date:** November 12, 2026

---

## OVERVIEW

The homepage renders 14 service section rails interleaved within the InfiniteProductFeed. Each rail is backed by a real database query and renders as a horizontal scroll of cards. Section order and visibility are admin-controlled via `home_page_sections` table.

### Section Rail Component
**File:** `resources/js/components/home/SectionRail.tsx`
- Receives: title, items (array of card shapes), seeAllUrl, icon
- Renders: section header with "See All" link + horizontal scroll of ProductCard components
- Empty state: section is hidden when items array is empty

### Card Shape (universal)
```typescript
{
  id: string
  title: string
  subtitle?: string
  image: string
  price: number
  originalPrice?: number
  rating?: number
  category: string
  vendor?: string
  type: 'product' | 'service' | 'healthcare' | 'learning' | 'job' | 'hotel' | 'flight' | 'food' | 'property' | 'worker' | 'deal'
  badge?: string
  link: string
}
```

---

## SECTION AUDIT MATRIX

### 1. Daily Deals
| Aspect | Value |
|---|---|
| Slug | `daily-deals` |
| Controller | `HomePageController::dailyDeals()` |
| Query | `Product::where('is_active', true)->whereNotNull('compare_price')->whereColumn('compare_price', '>', 'price')->orderByDesc('created_at')->limit(6)` |
| Model | Product |
| Table | products |
| See All | `/products` |
| Chain Status | **COMPLETE** |
| Card type | product |
| Purchase workflow | Add to cart → checkout |
| Notes | Only products with genuine discount (compare_price > price) |

### 2. Featured Products
| Aspect | Value |
|---|---|
| Slug | `featured` |
| Controller | `HomePageController::featuredProducts()` |
| Query | `Product::where('is_active', true)->orderByRaw('COALESCE(rating, 0) DESC')->orderByDesc('created_at')->limit(6)` |
| Model | Product |
| Table | products |
| See All | `/products` |
| Chain Status | **COMPLETE** |
| Card type | product |
| Purchase workflow | Add to cart → checkout |
| Notes | Auto-derived by rating, not admin-curated (G5) |

### 3. Deals
| Aspect | Value |
|---|---|
| Slug | `deals` |
| Controller | `HomePageController::dealCards()` |
| Query | `NeedItem::where('is_available', true)->orderByDesc('created_at')->limit(6)` |
| Model | NeedItem |
| Table | need_items |
| See All | `/deals` |
| Chain Status | **COMPLETE** |
| Card type | deal |
| Purchase workflow | Varies by deal type |
| Notes | Uses NeedItem entity from Needs module |

### 4. Services
| Aspect | Value |
|---|---|
| Slug | `services` |
| Controller | `HomePageController::serviceCards()` |
| Query | `ServiceDefinition::where('status', 'active')->limit(6)` topped up with `TaskPost::where('status', STATUS_OPEN)` |
| Models | ServiceDefinition + TaskPost |
| Tables | service_definitions, task_posts |
| See All | `/tasks` |
| Chain Status | **COMPLETE** |
| Card type | service |
| Purchase workflow | Booking or quote depending on service |
| Notes | Graceful fallback if tables missing |

### 5. E-Healthcare Service Providers
| Aspect | Value |
|---|---|
| Slug | `healthcare` |
| Controller | `HomePageController::healthcareCards()` |
| Query | `Doctor::where('is_available', true)->orderByDesc('rating')->limit(3)` + `AidRequest::publiclyVisible()->orderByDesc('created_at')->limit(3)` |
| Models | Doctor + AidRequest |
| Tables | doctors, aid_requests |
| See All | `/healthcare` |
| Chain Status | **COMPLETE** |
| Card type | healthcare |
| Purchase workflow | Book consultation (5 modes: in_person, virtual, virtual_at_center, home_visit, self_service) |
| Notes | Combines doctors and aid requests |

### 6. Jobs
| Aspect | Value |
|---|---|
| Slug | `jobs` |
| Controller | `HomePageController::jobCards()` |
| Query | `JobPost::where('is_active', true)->orderByDesc('created_at')->limit(6)` |
| Model | JobPost |
| Table | job_posts |
| See All | `/jobs` |
| Chain Status | **COMPLETE** |
| Card type | job |
| Purchase workflow | Apply for job |
| Notes | |

### 7. Hotels
| Aspect | Value |
|---|---|
| Slug | `hotels` |
| Controller | `HomePageController::hotelCards()` |
| Query | `Hotel::where('is_active', true)->orderByDesc('created_at')->limit(6)` |
| Model | Hotel |
| Table | hotels |
| See All | `/hotels` |
| Chain Status | **COMPLETE** |
| Card type | hotel |
| Purchase workflow | Assisted booking (no live provider) |
| Notes | No live hotel availability — request-based |

### 8. Transportation / Flights
| Aspect | Value |
|---|---|
| Slug | `transportation` |
| Controller | `HomePageController::flightCards()` |
| Query | `Flight::where('is_active', true)->orderByDesc('departure_time')->limit(6)` |
| Model | Flight |
| Table | flights |
| See All | `/flights` |
| Chain Status | **COMPLETE** |
| Card type | flight |
| Purchase workflow | Flight search → booking |
| Notes | 80 airports, 112 flights seeded. No live GDS. |

### 9. Food
| Aspect | Value |
|---|---|
| Slug | `food` |
| Controller | `HomePageController::restaurantCards()` |
| Query | `Restaurant::where('is_active', true)->orderByDesc('created_at')->limit(6)` |
| Model | Restaurant |
| Table | restaurants |
| See All | `/food` |
| Chain Status | **COMPLETE** |
| Card type | food |
| Purchase workflow | Order food |
| Notes | |

### 10. Agriculture
| Aspect | Value |
|---|---|
| Slug | `agriculture` |
| Controller | `HomePageController::agricultureCards()` |
| Query | `Product::where('is_active', true)->where('category', 'ilike', '%agric%')->orderByDesc('created_at')->limit(6)` |
| Model | Product |
| Table | products |
| See All | `/agriculture` |
| Chain Status | **COMPLETE** |
| Card type | product |
| Purchase workflow | Add to cart → checkout |
| Notes | Uses product category text match |

### 11. Real Estate
| Aspect | Value |
|---|---|
| Slug | `real-estate` |
| Controller | `HomePageController::propertyCards()` |
| Query | `Property::where('is_active', true)->orderByDesc('created_at')->limit(6)` |
| Model | Property |
| Table | properties |
| See All | `/properties` |
| Chain Status | **COMPLETE** |
| Card type | property |
| Purchase workflow | Enquiry / viewing appointment |
| Notes | |

### 12. Building Services
| Aspect | Value |
|---|---|
| Slug | `building-services` |
| Controller | `HomePageController::workerCards()` |
| Query | `ServiceWorker::where('is_available', true)->orderByDesc('rating')->limit(6)` |
| Model | ServiceWorker |
| Table | service_workers |
| See All | `/building-services` |
| Chain Status | **COMPLETE** |
| Card type | worker |
| Purchase workflow | Book or request quote |
| Notes | Also has 15 building material products |

### 13. Learn New Tech
| Aspect | Value |
|---|---|
| Slug | `learn` |
| Controller | `HomePageController::learningCards()` |
| Query | `Course::published()->orderByDesc('created_at')->limit(4)` |
| Model | Course |
| Table | courses |
| See All | `/learn` |
| Chain Status | **COMPLETE** |
| Card type | learning |
| Purchase workflow | Enroll / buy course |
| Notes | |

### 14. Recently Added
| Aspect | Value |
|---|---|
| Slug | `recently-added` |
| Controller | Derived client-side from `products.data.slice(0, 6)` |
| Query | Same as main product feed (created_at DESC) |
| Model | Product |
| Table | products |
| See All | `/products` |
| Chain Status | **COMPLETE** |
| Card type | product |
| Purchase workflow | Add to cart → checkout |
| Notes | Not independently queryable — slice of main feed |

---

## ADDITIONAL HOMEPAGE SECTIONS

### Recently Viewed
| Aspect | Value |
|---|---|
| Component | `RecentlyViewedSection.tsx` |
| Data source | localStorage (`recently_viewed_products`) |
| Backend | **NONE** — no `/api/recently-viewed` endpoint |
| Chain Status | **BROKEN** (G2) |
| Notes | Hook comment: "the authed /api/recently-viewed endpoint is the future server source" |

### Trending Items
| Aspect | Value |
|---|---|
| Component | `TripleBanner.tsx` |
| Data source | Client-side: products + learning + healthcare sorted by rating, top 8 |
| Backend | **NONE** — no dedicated trending endpoint |
| Chain Status | **PARTIAL** (G3) |
| Notes | "Trending" is actually "highest rated" — no view/sales/popularity tracking |

### Top Experts
| Aspect | Value |
|---|---|
| Component | `ExpertsShowcase.tsx` |
| Data source | Inertia prop `topExperts` OR `GET /api/experts` |
| Controller | `HomePageController::topExperts()` / `ExpertController::index()` |
| Models | Doctor + Course instructor + Vendor |
| Tables | doctors, courses, vendors |
| Chain Status | **COMPLETE** |
| Notes | Dual-path: SSR prop for first paint, API for dynamic fetch |

---

## TRANSACTION TYPE VERIFICATION

| Section | Transaction Type | Correct? |
|---|---|---|
| Daily Deals | Direct purchase | YES |
| Featured | Direct purchase | YES |
| Deals (NeedItem) | Varies | YES |
| Services | Booking or quote | YES |
| Healthcare | Booking (5 modes) | YES |
| Jobs | Application | YES |
| Hotels | Assisted booking | YES |
| Flights | Search → booking | YES |
| Food | Order | YES |
| Agriculture | Direct purchase | YES |
| Real Estate | Enquiry / viewing | YES |
| Building Services | Booking or quote | YES |
| Learn | Enrollment | YES |
| Recently Added | Direct purchase | YES |
| Top Experts | Booking or quote | YES |

All sections use the correct transaction type for their domain. No section forces a generic enquiry when direct purchase is available.

---

## SUMMARY

| Metric | Value |
|---|---|
| Total sections | 14 rails + 3 additional = 17 |
| Complete chains | 15/17 |
| Broken chains | 1 (Recently Viewed — G2) |
| Partial chains | 1 (Trending — G3) |
| Correct transaction types | 17/17 |
| See All links functional | 14/14 |
| Admin-controlled ordering | YES (via home_page_sections) |
| Admin-controlled visibility | YES (toggle is_active) |

*Awaiting "START" authorization.*
