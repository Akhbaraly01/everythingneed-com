# HOME E2E TEST EVIDENCE
## READ-ONLY Test Coverage Audit for Homepage
**Audit Date:** November 12, 2026

---

## 1. TEST SUITE SUMMARY

### Phase 15 Verification (Most Recent)
| Batch | Tests | Assertions | Status |
|---|---|---|---|
| Unit | 108 | 533 | PASS |
| Healthcare | 125 | 501 | PASS |
| Messaging | 34 | 122 | PASS |
| Pharmacy | 40 | 139 | PASS |
| Authentication | 47 | 161 | PASS |
| Architecture | 6 | 7 | PASS |
| Products + Orders | 86 | 346 | PASS |
| Rides | 49 | 262 | PASS |
| Needs (key) | 39 | 235 | PASS |
| BuildingServices + Delivery | 40 | 372 | PASS |
| WaveB/C/D | 55 | 632 | PASS |
| WaveF/G/H/I | 75 | 612 | PASS |
| WaveJ/K/L/M | 31 | 294 | PASS |
| WaveN-S/U | 82 | 687 | PASS |
| Security + Performance + Workspace | 98 | 520 | PASS |
| **TOTAL** | **915** | **5,394** | **ALL PASS** |

### System Metrics
- **327 test files** across Unit and Feature suites
- **0 failures**
- **TypeScript**: 0 errors
- **Vite build**: EXIT 0

---

## 2. HOMEPAGE-SPECIFIC TESTS

### Homepage Rendering
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/WaveD/WaveDHomeSectionsTest.php` | 8 | Guest root renders Home, customer root renders Home, console roles redirect, dashboard sections payload, empty state complete, promo copy from uiTexts, every vertical section surfaces real rows, daily deals only discounted, learning rail published only |
| `tests/Feature/Workspace/WorkspaceLandingTest.php` | 7 | Root redirects admin→console, customer→Home, worker→provider, vendor→portal, intended URL survives login, worker denied admin console, plain user denied provider |
| `tests/Feature/Admin/HomeSectionManagementTest.php` | 9 | Guest 401, content_manager list-only, administrator toggle/reorder, super_admin full control, validation, seeder idempotent, home props carry sections, SEO metadata honest, admin console renders |
| `tests/Feature/Web/CampaignBannersTest.php` | 2 | Seeder provides 6 active homepage banners, seeder is idempotent |
| `tests/Feature/Seo/StructuredDataTest.php` | 4 | Homepage emits SEO tags + WebSite JSON-LD, product page emits Product/Offer/Brand JSON-LD |
| `tests/Feature/Performance/HomeHealthcareQueryBudgetTest.php` | 3 | Home feed query count ≤6, doctors ≤4, homepage ≤40 |

### Product Discovery
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Products/HomeFeedTest.php` | 2 | Feed card shape with meta, pagination without overlap, page size clamp |
| `tests/Feature/Products/ProductSortTest.php` | 8 | All 6 sort options, default, unknown fallback, SQL injection neutralized, web products page honours sort |
| `tests/Feature/Products/ProductCrudTest.php` | 12+ | Anyone can list, unauthenticated can list, public hides inactive, catalogue manager sees inactive, view detail, video fields, vendor CRUD, admin CRUD, validation |
| `tests/Feature/Products/ProductRecommendationTest.php` | 3 | Related ranks same category first, inactive never in rails, unknown product 404 |
| `tests/Feature/Products/VariantOrderTest.php` | 3 | Variant price, product price, unavailable variant rejected |
| `tests/Feature/Products/AdminCreatedProductDiscoveryTest.php` | 9 | Admin product appears in listing, category, search, vendor scope, detail, typed search, discovery, vendor page |
| `tests/Feature/Search/SearchApiTest.php` | 4 | Min 2 chars, guest search, type filter, inactive exclusion |
| `tests/Feature/WaveP/SearchDiscoveryCoverageTest.php` | 4 | Server-side type + URL, 14 types advertised, unknown 422, type isolation |

### Cart and Checkout
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Checkout/CartApiTest.php` | 6 | Guest 401, server pricing, merge duplicates, totals, coupon, remove/clear |
| `tests/Feature/Checkout/ExtendedCouponTest.php` | 3 | Per-user limit, category-restricted, product-restricted |
| `tests/Feature/Checkout/CouponEdgeCasesTest.php` | 5 | Expired, inactive, max_uses, min_order, fixed cap, percentage, single-coupon |
| `tests/Feature/Checkout/CommerceHardeningTest.php` | 5 | Stock cap, coupon counting, discount recompute, vendor status, cart clear |
| `tests/Feature/WaveG/WaveGCartVariantTaxTest.php` | 5 | Cart totals, variant pricing, variant stock, paused vendor, inactive variant |
| `tests/Feature/WaveG/WaveGCatalogSlugTest.php` | 10 | Slug generation, product/vendor/category/deal slug pages, 301 redirects, 404, sub-pages |

### Orders
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Orders/ProductOrderTest.php` | 7 | Place order, insufficient stock, pay, vendor lifecycle, cross-vendor blocked, cancel restores stock, IDOR |
| `tests/Feature/Orders/OrderIdempotencyTest.php` | 3 | Same key returns original, different keys, no key |
| `tests/Feature/Journeys/CommerceJourneyTest.php` | 2 | Full chain browse→cart→checkout→pay→deliver, cross-vendor blocked |

### CMS
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Admin/CmsManagementTest.php` | 10 | Page CRUD, slug dedup, banner CRUD + public filter, soft delete, blog publish, announcement date window, CMS gate, media upload, cms_editor role |

### Customer Support
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Messaging/TicketDeskTest.php` | 6 | Internal notes hidden, status changes audited, department transfer, escalation once, satisfaction owner-only-once, manage permission |
| `tests/Feature/Messaging/TicketRealtimeTest.php` | 5 | Customer reply broadcasts, staff replies mask agent names, internal notes never broadcast, no double-broadcast, dead server resilience |
| `tests/Feature/Messaging/ChatTest.php` | 7 | Find-or-create, read receipts, stranger 403, empty message 422, user search excludes self, moderation, no email leak |

### Request Your Need
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Needs/NeedRequestWorkflowTest.php` | 6 | Full lifecycle, owner cannot bid, stranger cannot view offers, payment requires accepted offer, reject offer, double-pay rejected |
| `tests/Feature/Needs/NeedRequestCreationTest.php` | — | Creation validation |
| `tests/Feature/Needs/NeedRequestLifecycleTest.php` | — | Status transitions |
| `tests/Feature/Needs/CategoryAdminContactTest.php` | 11 | Category admin contact |
| `tests/Feature/Needs/CategoryPhotoPolicyTest.php` | 6 | Photo policy |

### Security
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Security/SecurityHardeningTest.php` | 12 | Table scope, ownership, client scope ignored, health endpoint, Paystack webhook, password reset, upload throttle, 2FA throttle, chat no email, CORS, 500 masked, 2FA flow |
| `tests/Feature/WaveQ/WaveQSecurityTest.php` | 11 | Guest mutations blocked, CMS console blocked, cross-user order denied, cross-vendor denied, server totals, wallet rejects negative, payment replay, upload rejects, CMS rejects scripts, unsafe URLs rejected, injection inert |
| `tests/Feature/Security/ObjectLevelAuthzProbeTest.php` | 4 | Home section admin writes, doctor availability scoped, provider profile scoped, directory no PII |
| `tests/Feature/Api/ApiHardeningTest.php` | 11 | 2FA throttle, building service auth, tasks auth, guest tasks, chat no email, notification 404, wallet throttle, Stripe webhook sig, API unauthorized JSON, API forbidden JSON |

### Page Rendering
| Test File | Tests | Coverage |
|---|---|---|
| `tests/Feature/Web/PageRenderSmokeTest.php` | 10 | Settings/cart/checkout render, admin CMS renders + blocks, admin navigation renders + blocks, property auth, building booking, account privacy |
| `tests/Feature/Web/CustomerPageRenderTest.php` | 20 | 15 authed pages render, 15 guest redirect, prescriptions renders, legacy 301, records with rows, 5 public pages, detail pages |
| `tests/Feature/WaveA/WaveADeadLinksAndPlaceholdersTest.php` | 8 | Logout POST, tickets/food/healthcare render, checkout payment, dead targets 404, CMS no placeholder, OTP seam |

---

## 3. LIVE HTTP VERIFICATION (Phase 15)

### Pages Verified
| Path | Status | Notes |
|---|---|---|
| `/` | 200 | Homepage renders |
| `/healthcare/consultations` | 200 | Consultations page |
| `/healthcare/doctors` | 200 | Doctors page |
| `/healthcare/labs` | 200 | Labs page |
| `/healthcare/aid` | 200 | Aid page |
| `/needs` | 200 | Needs page |
| `/learn` | 200 | Learn page |
| `/transportation` | 200 | Transportation page |
| `/flights` | 200 | Flights page |
| `/building-services` | 200 | Building services page |
| `/food` | 200 | Food page |
| `/hotels` | 200 | Hotels page |
| `/jobs` | 200 | Jobs page |
| `/properties` | 200 | Properties page |
| `/account` | 302 | Auth redirect (expected for guest) |
| `/admin` | 302 | Auth redirect (expected for guest) |
| `/healthcare/pharmaceutical-services` | 302 | Auth redirect (expected for guest) |
| `/healthcare/prescriptions` | 301 | Redirect to pharmaceutical-services |
| `/flight-services` | 301 | Redirect to /flights |

### API Endpoints Verified
| Endpoint | Status | Response |
|---|---|---|
| `GET /api/products?per_page=5` | 200 | Products with pagination meta |
| `GET /api/doctors` | 200 | 6 doctors |
| `GET /api/medicines` | 200 | 28 medicines |
| `GET /api/home/feed` | 200 | Feed with pagination |

---

## 4. TEST GAPS

### Missing Tests
| Area | Gap | Severity |
|---|---|---|
| Product comparison endpoint | No dedicated test | LOW |
| Image search endpoint | No test | LOW |
| Home feed endpoint | No dedicated test (covered in HomeFeedTest) | LOW |
| Recently viewed server endpoint | Endpoint doesn't exist (G2) | MEDIUM |
| Return request lifecycle | No dedicated test | MEDIUM |
| Dispute lifecycle | No dedicated test | MEDIUM |
| Refund processing | No dedicated test | MEDIUM |
| Suspended user API access | No test (G14) | LOW |
| Inactive product detail access | No test (G15) | LOW |
| Playwright E2E | Not configured | MEDIUM |

### Playwright Status
- **Not configured** in the project
- No browser automation MCP server confirmed available
- E2E journeys covered by Feature tests (CommerceJourneyTest, etc.)
- Browser screenshots not captured

---

## 5. BUILD VERIFICATION

| Check | Result |
|---|---|
| TypeScript (`tsc --noEmit`) | EXIT 0 (0 errors) |
| Vite production build | EXIT 0 (2803+ modules) |
| PHPUnit (15 batches) | 915 passed, 0 failed |
| Database | 120 active products, 80 airports, 112 flights, 28 medicines, 89 users |

---

*Awaiting "START" authorization for implementation phase.*
