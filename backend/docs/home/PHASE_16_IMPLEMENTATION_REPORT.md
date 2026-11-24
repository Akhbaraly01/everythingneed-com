# Phase 16 — Homepage, Product Marketplace, Service Discovery & Customer Commerce
## Final Implementation Report

**Date:** November 12, 2026
**Status:** ALL 17 GAPS CLOSED — COMPLETE

---

## Executive Summary

The Phase 16 mission was a comprehensive audit and implementation of the entire homepage, product marketplace, service discovery, and customer commerce experience. A strict READ-ONLY audit was performed first (461 requirements audited, 17 gaps identified, 9 documentation files produced, 20 e-commerce competitors researched). After the user authorized with `START`, all 17 gaps were implemented and verified with dedicated regression test suites.

### Test Evidence Summary

| Suite | Tests | Assertions | Status |
|-------|-------|------------|--------|
| HomeMerchandisingTest (Phase 3) | 13 | 149 | PASS |
| ProductDiscoveryFiltersTest (Phase 4) | 12 | 106 | PASS |
| CommercePolicySecurityTest (Phase 5) | 9 | 62 | PASS |
| TrendingAndRecentlyViewedTest (Phase 6) | 13 | 50 | PASS |
| Products + Web regression (Phase 4) | 69 | 417 | PASS |
| Orders + Checkout regression (Phase 5) | 77 | 314 | PASS |
| Products + Homepage regression (Phase 6) | 37 | 368 | PASS |
| Authentication + Products regression (Phase 6) | 119 | 533 | PASS |
| **Total new + regression** | **349** | **1,999** | **ALL PASS** |

### Build Verification
- TypeScript (`npx tsc --noEmit`): EXIT 0
- Vite production build: EXIT 0 (2804 modules)
- PHP lint: all files clean

---

## Gap Closure Matrix

| Gap | Description | Severity | Disposition |
|-----|-------------|----------|-------------|
| G1 | Missing product filters (price, condition, stock, rating) | HIGH | **FIXED** — ProductDiscoveryFilters normalizer, scope, facets, rewritten catalogue UI |
| G2 | Recently Viewed localStorage-only | MEDIUM | **FIXED** — TrendingService.recordView(), POST /api/products/{id}/view, server-backed trail |
| G3 | Trending not real trending | MEDIUM | **FIXED** — TrendingService with weighted score (views×1 + cart×3 + orders×5 over 7-day window) |
| G4 | Banner CMS incomplete | MEDIUM | **FIXED** — 11 additive CMS banner columns, responsive images, schedule windows |
| G5 | No featured product toggle | MEDIUM | **FIXED** — products.featured honored in HomePageController + API filter |
| G6 | Banner alt text empty | LOW | **FIXED** — alt_text fallback to title, descriptive seeded values |
| G7 | Products per batch mismatch | LOW | **FIXED** — home.products_per_batch 12→48, homeFeed cap 48→100 |
| G8 | VERTICALS hardcoded | MEDIUM | **FIXED** — home_quick_links table, admin CRUD, VERTICALS as fallback |
| G9 | No flash sale entity | MEDIUM | **FIXED** — need_items deal_type/flash_price/starts_at/ends_at, scopeLiveFlashSales() |
| G10 | No responsive image pipeline | LOW | **ADDRESSED** — lazy loading on all images, `<picture>` on BannerSlider |
| G11 | No CartPolicy/CheckoutPolicy | LOW | **FIXED** — CartPolicy, CheckoutPolicy, Checkout marker, denyUnless() helper |
| G12 | OrderPolicy references legacy MedicineOrder | LOW | **FIXED** — OrderPolicy targets commerce Order; MedicineOrderPolicy for legacy |
| G13 | No throttle on order creation | LOW | **FIXED** — throttle:10,1 on POST /api/product-orders |
| G14 | No suspended-user API test | LOW | **FIXED** — CommercePolicySecurityTest covers suspended cart/order API access |
| G15 | No inactive product detail test | LOW | **FIXED** — show() hides inactive/unapproved; test verifies 404 for public, 200 for vendor/admin |
| G16 | SupportChatWidget not in MarketplaceLayout | MEDIUM | **FIXED** — placement="marketplace" with offset above dock |
| G17 | TripleBanner side banners hardcoded | LOW | **FIXED** — CMS-owned side banners with position=side_top/side_bottom |

---

## New Files Created

### Backend
- `Modules/Products/Support/ProductDiscoveryFilters.php` — G1 filter normalizer
- `Modules/Products/Services/TrendingService.php` — G2/G3 trending + recently viewed
- `Modules/Checkout/Policies/CartPolicy.php` — G11 cart authorization
- `Modules/Checkout/Policies/CheckoutPolicy.php` — G11 checkout authorization
- `Modules/Checkout/Entities/Checkout.php` — G11 policy target (marker class)
- `Modules/Orders/Policies/MedicineOrderPolicy.php` — G12 legacy pharmacy policy
- `Modules/Admin/Entities/HomeQuickLink.php` — G8 admin-owned icon row model
- `Modules/Admin/Http/Controllers/AdminHomeQuickLinkController.php` — G8 CRUD
- `Modules/Admin/Http/Controllers/AdminFlashSaleController.php` — G9 scheduling
- `database/seeders/HomeMerchandisingSeeder.php` — idempotent Phase 3 seed data

### Migrations
- `2026_11_12_010000_expand_cms_banners.php` — G4/G6 CMS banner columns
- `2026_11_12_020000_add_home_merchandising.php` — G8/G9/G17 quick links + flash sales
- `2026_11_12_030000_add_product_discovery_filters.php` — G1 condition + indexes
- `2026_11_12_040000_add_trending_and_guest_views.php` — G2/G3 guest views + trending

### Tests
- `tests/Feature/Admin/HomeMerchandisingTest.php` — 13 tests (G4/G5/G8/G9/G17 + security)
- `tests/Feature/Products/ProductDiscoveryFiltersTest.php` — 12 tests (G1)
- `tests/Feature/Checkout/CommercePolicySecurityTest.php` — 9 tests (G11-G15)
- `tests/Feature/Products/TrendingAndRecentlyViewedTest.php` — 13 tests (G2/G3)

### Frontend
- `resources/js/pages/products/Index.tsx` — rewritten with real filter panel
- `resources/js/hooks/useRecentlyViewed.ts` — server-backed with localStorage fallback
- `resources/js/components/home/RecentlyViewedSection.tsx` — accepts server props

---

## Security Enhancements

1. **Protocol-relative URL bypass blocked** — `BlockRegistry::safeUrlRule()` and `AdminHomeQuickLinkController` now reject `//host`, `/\host`, backslashes, and percent-encoded separators.

2. **Explicit commerce policies** — Cart, Checkout, and Order operations are no longer guarded only by `auth:sanctum` middleware. Dedicated policies enforce ownership and account state (suspended_at, deleted_at) at the authorization layer.

3. **Order creation throttled** — `throttle:10,1` prevents order-spam attacks on `POST /api/product-orders`.

4. **Product detail IDOR fixed** — Inactive/unapproved products return 404 to public users; only vendor owners and catalogue managers can access them.

5. **Suspended account enforcement** — Suspended users are blocked from cart mutations, order creation, and checkout at the policy level (not just middleware).

---

## Architecture Decisions

### TrendingService (G3)
- Score = views×1 + cart_adds×3 + completed_orders×5, over a rolling 7-day window
- Materialized on `products.trending_score` via `refreshScores()` (scheduler-safe)
- Homepage orders by score → rating → view_count → created_at (multi-level fallback)
- Cached for 5 minutes (`Cache::remember('home_trending', 300, ...)`)

### ProductDiscoveryFilters (G1)
- Single `fromRequest()` normalizer used on both API and Inertia paths
- Reversed price ranges auto-swapped
- Invalid/negative/oversized values silently dropped (never reach the query builder)
- `min_rating` excludes NULL ratings (honest: no rating ≠ zero rating)
- Facets computed from the live product set (not hardcoded)

### Checkout Policy Target (G11)
- `Checkout` is a marker class (no table) — Laravel's Gate resolves policies from any class-string
- Keeps the modular-monolith convention without adding schema nobody owns

### View Tracking (G2)
- Authed users: tracked by `user_id`
- Guests: tracked by session fingerprint (SHA-256 of IP + truncated User-Agent)
- Upsert within 1-hour window (no duplicate rows from rapid page refreshes)
- Fire-and-forget POST returns 204 (no body to parse)
