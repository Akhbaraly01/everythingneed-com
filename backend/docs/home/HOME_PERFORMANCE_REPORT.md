# HOME PERFORMANCE REPORT
## READ-ONLY Performance Baseline and Optimization Audit
**Audit Date:** November 12, 2026

---

## 1. PERFORMANCE BASELINE

### Query Budget Tests (Verified)
| Test | Metric | Budget | Status |
|---|---|---|---|
| HomeHealthcareQueryBudgetTest | Homepage total queries | ≤40 | VERIFIED |
| HomeHealthcareQueryBudgetTest | Home feed queries | ≤6 | VERIFIED |
| HomeHealthcareQueryBudgetTest | Doctors index queries | ≤4 | VERIFIED |
| WaveRPerformanceTest | Product listing N+1 | ≤6 | VERIFIED |

### Key Query Patterns
| Location | Pattern | Purpose |
|---|---|---|
| HomePageController::marketplaceData() | `Product::with('vendor:id,store_name')` | Eager load vendor, column-only |
| ProductController::homeFeed() | Lightweight select (7 fields only) | Minimal payload |
| CartController::show() | `Cart::with('items.product.vendor', 'items.variant')` | Full eager loading |
| ChatController::conversations() | `with(['customer:id,name','worker:id,name'])` | Column-only, no PII |

### Pagination
| Endpoint | Min | Max | Default |
|---|---|---|---|
| Homepage products | 4 | 100 | 48 |
| Home feed API | 1 | 48 | 12 |
| Product related | 4 | 24 | 8 |
| Product listing | standard | standard | standard |

---

## 2. DATABASE INDEXES

### Products Table
| Index | Columns | Type |
|---|---|---|
| idx_products_vendor_id | vendor_id | B-tree |
| idx_products_category | category | B-tree |
| idx_products_is_active | is_active | B-tree |
| idx_products_brand_id | brand_id | B-tree (FK) |

### Orders Table
| Index | Columns | Type |
|---|---|---|
| idx_orders_user_id | user_id | B-tree |
| idx_orders_order_number | order_number | UNIQUE |
| idx_orders_status | status | B-tree |
| idx_orders_user_status | (user_id, status) | Composite |

### Other Critical Tables
| Table | Indexes |
|---|---|
| order_items | order_id, product_id, vendor_id |
| vendor_orders | vendor_id, customer_id, status, created_at |
| order_tracking | order_id, user_id |
| product_reviews | product_id, user_id |
| audit_logs | created_at |
| payments | (status, created_at) composite |
| notifications | (user_id, is_read) composite |
| home_page_sections | is_active, order |
| system_settings | key (unique + index) |

---

## 3. CACHING

| Cache Key | TTL | Purpose | Invalidation |
|---|---|---|---|
| `home_products_per_batch` | 300s (5 min) | Products per batch setting | Cleared on settings update |
| `rbac.matrix` | Persistent | Permission matrix | Cleared on role change |
| `user.permissions.{userId}` | Persistent | Per-user permissions | Cleared on grant/revoke |
| CMS page cache | Per-slug | Page block structure | Invalidated on builder mutation |
| Analytics cache | Per-range | Analytics overview | Range-based expiry |

### Not Cached (Always Fresh)
- Product listings (always queried)
- Cart contents (always queried)
- Order data (always queried)
- Search results (always queried)

---

## 4. IMAGE OPTIMIZATION

### Server-Side
| Feature | Implementation | Status |
|---|---|---|
| Upload resize | MediaService with GD | VERIFIED |
| Max width/height | Configurable per upload | VERIFIED |
| JPEG resize | Preserve aspect ratio | VERIFIED |
| PNG resize | No upscaling | VERIFIED |
| GIF passthrough | Animation preserved | VERIFIED |
| WebP acceptance | Accepted as upload | VERIFIED |
| Placeholder art | GD-generated 800x800 cards, 1200x320 banners | VERIFIED |
| Dead host prevention | Architectural test bans placeholder services | VERIFIED |

### NOT Implemented
| Feature | Status | Impact |
|---|---|---|
| Responsive image variants (srcset) | NOT IMPLEMENTED (G10) | LCP suboptimal |
| WebP transcoding | NOT IMPLEMENTED | Bandwidth waste on older browsers |
| Image CDN | NOT IMPLEMENTED | Server bandwidth usage |
| Lazy loading | VERIFIED (`loading="lazy"`) | — |

---

## 5. FRONTEND PERFORMANCE

### Bundle
| Metric | Value |
|---|---|
| Build tool | Vite |
| Modules | 2803+ |
| Build status | EXIT 0 (successful) |
| TypeScript | 0 errors |

### Code Splitting
- Vite default code splitting
- No manual chunk optimization
- No route-level lazy loading (Inertia SSR)

### API Payload Optimization
- Home feed: 7 fields per product (lightweight)
- Product detail: Full resource with relationships (whenLoaded)
- Cart: Computed totals server-side (no client computation)

---

## 6. LOAD TIME FACTORS

### Homepage Initial Load
| Factor | Impact | Status |
|---|---|---|
| Server-side rendering (Inertia SSR) | Fast first paint | VERIFIED |
| Product query with eager loading | No N+1 | VERIFIED |
| 11 section sub-queries (each limit 6) | Minimal | VERIFIED |
| Cart count query (eager items) | Single query | VERIFIED |
| Banner fetch (client-side) | Non-blocking | VERIFIED |
| Category fetch | Single query | VERIFIED |

### Client-Side API Calls (non-blocking)
1. `GET /api/cms/banners/public` — BannerSlider
2. `GET /api/need-categories` — NeedCarousel
3. `GET /api/experts` — ExpertsShowcase (fallback only)
4. `GET /api/search?q=...` — Header search (debounced 250ms)
5. `GET /api/home/feed?page=N` — Load More (on click only)

### Potential Bottlenecks
| Bottleneck | Severity | Mitigation |
|---|---|---|
| 11 separate section queries on homepage | LOW | Each limited to 6 rows, try/catch wrapped |
| No product API response caching | LOW | Fresh data is intentional for commerce |
| No image CDN | MEDIUM | Consider for production scale |
| No srcset responsive images | LOW | Images resized on upload to single dimension |
| Vite bundle size | NOT MEASURED | Would benefit from chunk analysis |

---

## 7. RECOMMENDATIONS

### High Priority
1. **Add price range index**: `products(price)` index for price filtering (G1)
2. **Add throttle to order creation**: Rate limit `POST /api/product-orders` (G13)

### Medium Priority
3. **Responsive image pipeline**: Generate srcset variants on upload (G10)
4. **Product API caching**: Cache category-level listings with short TTL
5. **WebP transcoding**: Convert JPEG/PNG to WebP for supporting browsers

### Low Priority
6. **Vite chunk analysis**: Manual route-level splitting
7. **Query count monitoring**: Log slow queries in production
8. **Image CDN integration**: Consider Cloudflare or similar

---

## 8. PERFORMANCE TEST EVIDENCE

### HomeHealthcareQueryBudgetTest Results
```
✓ Home feed query count is independent of page size (≤6 queries)
✓ Doctors index query count is independent of page size (≤4 queries)
✓ Home page query count is independent of catalog size (≤40 queries)
```

### WaveRPerformanceTest Results
```
✓ Hot path indexes exist on critical tables
✓ Analytics overview is cached
✓ CMS revision prune works
✓ Needs expire properly
✓ Notifications prune works
✓ Domain event listeners are queued
✓ Product listing N+1 avoidance (≤6 queries)
```

*Awaiting "START" authorization.*
