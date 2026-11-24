# PRODUCT DISCOVERY ARCHITECTURE
## READ-ONLY Audit of Product Marketplace Discovery System
**Audit Date:** November 12, 2026

---

## 1. ARCHITECTURE OVERVIEW

### Data Flow
```
HomePageController::marketplaceData()
    ↓
Product::with('vendor:id,store_name')
    ->where('is_active', true)
    ->orderByDesc('created_at')
    ->paginate($perBatch)
    ↓
Inertia prop: products { data, current_page, last_page, total }
    ↓
Home/Index.tsx → InfiniteProductFeed
    ↓
Initial render (SSR) + Load More via GET /api/home/feed
    ↓
ProductController::homeFeed()
    → ProductService::getActiveProducts(page, perPage)
    → Lightweight card shape: {id, name, price, image, category, type, link}
```

### Product Model
**File:** `Modules/Products/Entities/Product.php`
- UUID primary key
- Soft deletes
- 26 fillable fields
- Relationships: brand, variants, vendor, reviews
- Scopes: active, search (ILIKE), applySort (6 whitelisted options)
- Publication states: draft, published, hidden, archived

---

## 2. PRODUCT LISTING API

### Endpoints
| Endpoint | Controller Method | Auth | Purpose |
|---|---|---|---|
| `GET /api/products` | `index` | Public | Full listing with filters |
| `GET /api/home/feed` | `homeFeed` | Public | Lightweight card shape for infinite scroll |
| `GET /api/products/{id}` | `show` | Public | Single product detail |
| `GET /api/products/{id}/related` | `related` | Public | Recommendations |
| `GET /api/products/comparison` | `comparison` | Auth | Product comparison |

### Listing Filters (ProductService::getProducts)
| Filter | Parameter | Implementation | Status |
|---|---|---|---|
| Search | `search` | ILIKE on name | VERIFIED |
| Category | `category` | Exact match | VERIFIED |
| Vendor | `vendor_id` | UUID exact match | VERIFIED |
| Brand | `brand_id` | UUID exact match | VERIFIED |
| Active | `is_active` | Forced true for public | VERIFIED |
| Approved | `approved_at` | whereNotNull for public | VERIFIED |
| Sort | `sort` | 6 whitelisted options | VERIFIED |
| Price range | — | NOT IMPLEMENTED | G1 |
| Condition | — | NOT IMPLEMENTED | G1 |
| In-stock only | — | NOT IMPLEMENTED | G1 |
| Rating threshold | — | NOT IMPLEMENTED | G1 |
| Subcategory | — | Field exists, not wired | G1 |
| Attribute/spec | — | NOT IMPLEMENTED | G1 |

### Sorting Options
| Key | ORDER BY |
|---|---|
| `price_asc` | price ASC |
| `price_desc` | price DESC |
| `name_asc` | name ASC |
| `name_desc` | name DESC |
| `rating` | COALESCE(rating, -1) DESC, created_at DESC |
| `popular` | reviews_count DESC, created_at DESC |
| default | created_at DESC (newest) |

### Pagination
- **Standard Laravel paginator**
- **per_page clamping**: homeFeed caps at 1-48, default 12
- **Homepage**: productsPerBatch from system_settings (default 48, range 4-100)

---

## 3. HOME FEED ENDPOINT

**File:** `Modules/Products/Http/Controllers/ProductController.php` line 295

### Response Shape
```json
{
  "data": [
    {
      "id": "uuid",
      "name": "Product Name",
      "price": 99.99,
      "image": "/storage/products/xxx.jpg",
      "category": "Electronics",
      "type": "product",
      "link": "/products/product-slug"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 48,
    "total": 120
  }
}
```

### Features
- Lightweight: only 7 fields per product (no heavy columns)
- Pagination meta included
- per_page clamped to 1-48
- Deduplication handled client-side (Set-based)

---

## 4. UNIFIED SEARCH

**File:** `Core/Services/SearchService.php`

### discover($term, $type)
- Cross-domain ILIKE search across 15+ vertical types
- Products filtered by is_active=true
- Each result stamped with type and canonical URL
- Type filter support

### SearchController
**File:** `Modules/Search/Http/Controllers/SearchController.php`
- Minimum 2 characters
- Type whitelist validation
- Debounced client-side (250ms)

### Image Search
**File:** `Modules/Search/Http/Controllers/ImageSearchController.php`
- AI vision gateway (services.ai)
- Max 5MB upload
- Throttle: 10 requests per minute

### Search Suggestion Categories (Header)
1. Products
2. Categories
3. Services
4. Needs
5. Doctors
6. Experts
7. Vendors
8. Courses
9. Jobs
10. Hotels
11. Restaurants
12. Properties
13. Agriculture
14. Building

---

## 5. PRODUCT RECOMMENDATIONS

**File:** `Modules/Products/Services/ProductRecommendationService.php`

### Scoring Algorithm
| Signal | Score |
|---|---|
| Subcategory match | +40 |
| Category match | +20 |
| Vendor match | +15 |
| Shared attributes | +5 each (max 20) |
| Price proximity ≤10% | +10 |
| Price proximity ≤30% | +6 |
| Price proximity ≤60% | +3 |
| Rating | rating × 3 (max 15) |
| Reviews count | max 10 |
| Media present | +5 |
| In stock | +5 / out of stock -8 |

- Candidate limit: 300
- Only is_active=true products
- Returns `related` (same shelf) and `more` (discovery) arrays

---

## 6. PRODUCT DETAIL PAGE

### Data Available
| Field | Source | Display Status |
|---|---|---|
| Name | Product.name | VERIFIED |
| Brand | Brand.name (relationship) | VERIFIED |
| Description | Product.description | VERIFIED |
| Specifications | Product.specifications (JSON) | VERIFIED |
| Features | Product.attributes (JSON) | VERIFIED |
| Images | Product.images (JSON array) | VERIFIED |
| Image gallery | Product.images | VERIFIED |
| Video | Product.video_url | VERIFIED |
| Variants | ProductVariant relationship | VERIFIED |
| SKU | Product.sku | VERIFIED |
| Stock | Product.stock_quantity | VERIFIED |
| Seller | Vendor.store_name | VERIFIED |
| Rating | Product.rating | VERIFIED (only when not null) |
| Reviews | ProductReview relationship | VERIFIED |
| Price | Product.price | VERIFIED |
| Compare price | Product.compare_price | VERIFIED |
| Discount | Product.discount_percent | VERIFIED |

### Actions Available
- Quantity selector
- Variant selection
- Add to Cart (`POST /api/cart/items`)
- Buy Now (cart + redirect)
- Price breakdown
- Discount information
- Wishlist add/remove
- Compare add
- Share

### Gaps
- No "Ask Customer Support" action with product context auto-attached
- Warranty, returns policy not systematically displayed (data in JSON fields but not structured UI)
- Delivery estimate not always shown on detail page

---

## 7. SEED DATA

### Product Count
- **120 active products** in database
- 35 from factory (20 electronics + 15 clothing)
- 15 from BuildingMaterialsSeeder
- 5 agriculture from DemoDataSeeder
- 38 added in Phase 15 seeding
- Additional from various seeders

### Categories
6 seeded: Electronics, Clothing, Home & Garden, Sports, Books, Health & Beauty

### Brands
10 seeded: Samsung, Apple, Nike, Adidas, Sony, Dell, HP, Lenovo, Puma, Under Armour

### Images
- ProductImageSeeder generates GD-based placeholder art
- Real photos from `database/seeders/assets/products/` when available
- No dead external image hosts (architecturally enforced)

### Shipping Rates
2 seeded: Standard ($4.99, free over $50), Express ($12.99)

---

## 8. PERFORMANCE

### Query Budget (Tested)
| Metric | Budget | Test |
|---|---|---|
| Homepage total queries | ≤40 | HomeHealthcareQueryBudgetTest |
| Home feed queries | ≤6 | HomeHealthcareQueryBudgetTest |
| Product listing N+1 | ≤6 | WaveRPerformanceTest |

### Eager Loading
- `Product::with('vendor:id,store_name')` — column-only select
- No lazy loading in hot paths

### Indexes
| Table | Indexes |
|---|---|
| products | vendor_id, category, is_active, brand_id |
| product_reviews | product_id, user_id |
| product_variants | product_id |

### Caching
- `home_products_per_batch` — 5 minute TTL
- No product-level caching (fresh data always)

---

## 9. GAPS AND RECOMMENDATIONS

| # | Gap | Impact | Effort |
|---|---|---|---|
| G1 | Missing filters (price, condition, availability, rating) | HIGH — reduces discoverability | Medium |
| G7 | Batch size mismatch (100 vs 48 cap) | LOW | Trivial |
| G10 | No responsive image pipeline | LOW | Large |
| — | No "Ask Support with product context" | MEDIUM | Small |
| — | Warranty/returns not structured in UI | LOW | Small |
| — | No product condition field on model | LOW | Small |

*Awaiting "START" authorization.*
