# HOMEPAGE CMS ARCHITECTURE
## READ-ONLY Audit of Homepage Content Management System
**Audit Date:** November 12, 2026

---

## 1. CMS OVERVIEW

The homepage CMS consists of several independent admin management interfaces:

| Component | Admin Route | Controller | Status |
|---|---|---|---|
| Banners | `/api/admin/cms/banners` | AdminCmsController | PARTIAL (G4) |
| Home Sections | `/api/admin/home-sections` | AdminHomeSectionController | VERIFIED |
| Navigation | `/api/admin/navigations` | AdminNavigationController | VERIFIED |
| Categories | `/admin/categories` | CategoryController | VERIFIED |
| CMS Pages | `/api/admin/cms/pages` | AdminCmsController | VERIFIED |
| Media | `/api/admin/cms/media` | AdminCmsController | VERIFIED |
| Announcements | `/api/admin/cms/announcements` | AdminCmsController | VERIFIED |
| Blog | `/api/admin/cms/blog` | AdminCmsController | VERIFIED |
| Page Builder Blocks | `/api/admin/cms/blocks` | AdminCmsController | VERIFIED |
| Settings | `/admin/settings` | SettingsController | VERIFIED |
| Deals | `/api/admin/deals/*` | AdminDealController | PARTIAL |

---

## 2. BANNER MANAGEMENT

### Admin Interface
**File:** `resources/js/pages/admin/Cms.tsx` — "Banners" tab

### Manageable Fields
| Field | DB Column | Admin Editable | Status |
|---|---|---|---|
| Title | `title` | YES | VERIFIED |
| Image URL | `image_url` | YES | VERIFIED |
| Link URL | `link_url` | YES | VERIFIED |
| Position | `position` | YES (default 'homepage') | VERIFIED |
| Sort Order | `sort_order` | YES | VERIFIED |
| Active | `is_active` | YES | VERIFIED |

### NOT Manageable (Hardcoded in Frontend)
| Field | Status | Implementation |
|---|---|---|
| Subtitle | NOT IMPLEMENTED (G4) | Hardcoded empty string in BannerSlider.tsx |
| CTA text | NOT IMPLEMENTED (G4) | Hardcoded "View" |
| Gradient | NOT IMPLEMENTED (G4) | Cycled through 6 hardcoded gradients |
| Icon | NOT IMPLEMENTED (G4) | Cycled through 6 hardcoded lucide icons |
| Mobile image | NOT IMPLEMENTED | Single image_url only |
| Start date | NOT IMPLEMENTED | No column on cms_banners |
| End date | NOT IMPLEMENTED | No column on cms_banners |
| Alt text | NOT IMPLEMENTED (G6) | `alt=""` empty |
| Draft/published | PARTIAL | Only is_active boolean |

### Banner Slider Component
**File:** `resources/js/components/Marketplace/BannerSlider.tsx`
- Fetches `GET /api/cms/banners/public`
- Auto-play 5s, pause on hover/touch
- `prefers-reduced-motion` respected
- Prev/next + dot indicators
- Touch/swipe support
- `loading="lazy"` on images

### Public API
```php
// routes/api.php line 71
Route::get('/cms/banners/public', function() {
    return DB::table('cms_banners')
        ->where('is_active', true)
        ->whereNull('deleted_at')
        ->orderBy('sort_order')
        ->limit(12)
        ->get();
});
```

---

## 3. HOME SECTION MANAGEMENT

### Admin Interface
**File:** `resources/js/pages/admin/HomeSections.tsx`
**Route:** `GET /admin/home-sections`

### Manageable Fields
| Field | DB Column | Admin Editable |
|---|---|---|
| Section name | `name` | YES (Super Admin only for create) |
| Section slug | `slug` | YES (unique) |
| Active/visible | `is_active` | YES (toggle) |
| Order | `order` | YES (up/down reorder) |

### Seeded Sections (14)
1. featured
2. deals
3. services
4. healthcare
5. jobs
6. hotels
7. transportation
8. food
9. agriculture
10. real-estate
11. building-services
12. learn
13. recently-added
14. daily-deals

### RBAC
| Role | List | Toggle | Reorder | Create | Delete |
|---|---|---|---|---|---|
| Guest | 401 | 401 | 401 | 401 | 401 |
| Plain user | 403 | 403 | 403 | 403 | 403 |
| content_manager | YES | 403 | 403 | 403 | 403 |
| administrator | YES | YES | YES | 403 | 403 |
| super_admin | YES | YES | YES | YES | YES |

### Frontend Resolution
**File:** `Home/Index.tsx` — `resolveSection()` function
- Maps admin slugs to data sources
- Only 14 known slugs produce content
- Unknown slug renders nothing (by design)
- Section order follows `home_page_sections.order` column

### Gaps
- Section titles/descriptions are NOT manageable (hardcoded in resolveSection switch)
- No scheduling (start/end dates on sections)
- No draft/preview/publish workflow for sections
- No revision history for section changes
- Section content is not localized

---

## 4. EIGHT HOMEPAGE ICONS

### CategoryGrid Component
**File:** `resources/js/components/Marketplace/CategoryGrid.tsx`

### Data Sources (merged):
1. **DB categories** — `Category::where('is_active', true)->orderBy('sort_order')`
2. **VERTICALS constant** — 23 hardcoded entries in `resources/js/lib/verticals.ts`
3. **siteNav.category** — admin-managed navigation items

### Configurability
| Aspect | DB Configurable | Hardcoded |
|---|---|---|
| Category name | YES | — |
| Category slug | YES | — |
| Category icon | YES (Lucide name string) | — |
| Category is_active | YES | — |
| Category sort_order | YES | — |
| Vertical label | — | YES (in VERTICALS) |
| Vertical icon | — | YES |
| Vertical gradient | — | YES (in GRADIENTS array) |
| Vertical href | — | YES |
| Vertical blurb | — | YES |

### Gap (G8)
The VERTICALS array defines 23 verticals with fixed icons, gradients, hrefs, and blurbs. These are compiled into the frontend JavaScript and cannot be edited from the admin panel without a code deployment.

---

## 5. FEATURED PRODUCTS

### Current Implementation
- Queries `Product::orderByRaw('COALESCE(rating, 0) DESC')->limit(6)`
- Auto-derived by rating — no admin curation
- Product model has `featured` boolean column but it is **NOT used in the query**

### NOT Implemented (G5)
- No admin interface to mark products as featured
- No start/end dates for featured placement
- No placement configuration
- No display limit configuration
- No preview
- No scheduling

---

## 6. DEALS MANAGEMENT

### Admin Deal Routes
Under `/api/admin/deals/*` with `permission:deals.*` middleware.

### Current Implementation
- Coupons: full CRUD with restrictions
- Product-level: `compare_price` and `discount_percent` fields
- Daily deals rail: products where `compare_price > price`

### NOT Implemented
- Flash sale entity with time windows (G9)
- Deal scheduling (start/end on product promotions)
- Campaign pricing
- BOGO / bundle deals
- Tiered pricing
- Vendor-specific promotions
- Promotion reporting

---

## 7. NAVIGATION MANAGEMENT

### Admin Interface
**File:** `resources/js/pages/admin/Navigation.tsx`

### Manageable
| Field | Status |
|---|---|
| Navigation groups (header, footer, category, more) | VERIFIED |
| Nav items per group | VERIFIED |
| Item label, URL, icon, order, active | VERIFIED |
| Reorder items | VERIFIED |

### Frontend Usage
- Header reads `siteNav.header` and `siteNav.more`
- Footer reads `siteNav.footer`
- CategoryGrid reads `siteNav.category`
- Mobile drawer reads filtered header items

**Status: VERIFIED**

---

## 8. SETTINGS MANAGEMENT

### Admin Interface
**File:** `resources/js/pages/admin/Settings.tsx`
**Route:** `GET /admin/settings`

### Homepage-Related Settings
| Key | Default | Range | Status |
|---|---|---|---|
| `home.products_per_batch` | 48 | 4-100 | VERIFIED |

### Other Settings
- Feature flags (public via `GET /api/settings/public`)
- Social links
- App download links
- UI texts (used by PromoCard, NeedCarousel)
- Locale/currency configuration

---

## 9. PAGE BUILDER BLOCKS

### Admin Interface
**File:** `resources/js/pages/admin/Cms.tsx` — Page Builder section

### Implementation
- Structured blocks (not raw HTML — security enforced)
- Block types: heading, paragraph, image, grid, CTA, etc.
- Per-page block management
- Revision history (for CMS pages)
- Block resolver resolves thumbnails from entities

### Security
- No raw HTML execution
- Scripts and PHP tags rejected (tested by WaveQSecurityTest)
- Unsafe image URLs rejected (javascript: protocol)
- Unknown block types rejected

**Status: VERIFIED**

---

## 10. MEDIA MANAGEMENT

### Admin Interface
**File:** `resources/js/pages/admin/Cms.tsx` — Media tab

### Features
- Upload via `POST /api/admin/cms/media`
- GD-based image resize on upload
- Supported: jpg, jpeg, png, gif, webp, svg, pdf
- Max size: 25MB (non-video), 500MB (video)
- Stored on public disk
- MediaItem records for tracking

**Status: VERIFIED**

---

## 11. GAP SUMMARY

| # | Gap | Severity | Component |
|---|---|---|---|
| G4 | Banner subtitle/CTA/gradient/icon not manageable | MEDIUM | Banners |
| G5 | No featured product admin toggle | MEDIUM | Featured |
| G6 | Banner image alt text empty | LOW | Banners |
| G8 | VERTICALS hardcoded | MEDIUM | Icons |
| G9 | No flash sale entity | MEDIUM | Deals |
| G17 | TripleBanner side banners hardcoded | LOW | Banners |
| — | Section titles/descriptions not manageable | MEDIUM | Sections |
| — | No section scheduling | LOW | Sections |
| — | No section draft/preview | LOW | Sections |
| — | No section revision history | LOW | Sections |
| — | Payment methods hardcoded in footer | LOW | Footer |
| — | Contact info hardcoded in footer | LOW | Footer |

*Awaiting "START" authorization.*
