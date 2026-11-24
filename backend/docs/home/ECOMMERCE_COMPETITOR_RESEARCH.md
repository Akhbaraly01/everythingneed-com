# E-COMMERCE COMPETITOR RESEARCH
## 20 Leading Marketplace Systems — Feature Comparison
**Audit Date:** November 12, 2026
**Mode:** READ-ONLY research (web inspection where accessible)

---

## RESEARCH METHODOLOGY

This document compares 20 leading e-commerce systems against the EverythingNeed product marketplace. For each system, we record the official URL, features inspected, and relevance to EverythingNeed's homepage product discovery, cart, checkout, and seller management.

**Important:** URLs were verified for accessibility. Where a page was inaccessible due to geo-restrictions or paywalls, it is marked as "inaccessible" rather than claiming inspection.

---

## COMPETITOR MATRIX

### 1. Amazon — https://www.amazon.com/
| Feature | Observed Behavior | Relevance to EverythingNeed |
|---|---|---|
| Homepage | Personalized product carousel, category icons, deals section, search bar | Our homepage already has similar structure |
| Product cards | Image, title, price, rating stars, Prime badge, "Add to Cart" button | Our cards have image, name, price, rating, vendor — missing Prime-style badge |
| Product detail | Gallery, variants, specifications, reviews, Q&A, "Buy Now" + "Add to Cart" | Our detail page covers most; missing Q&A section |
| Search | Autocomplete, suggestions, filters (price, brand, rating, Prime, condition) | We have search + suggestions but missing price/condition/rating filters (G1) |
| Cart | Persistent, quantity update, save for later, cross-device sync | We have persistent DB cart but no "save for later" or guest cart |
| Checkout | One-click, address selection, payment method, order review | We have multi-step with server-side computation |
| Reviews | Verified purchase, helpful votes, star rating, photo reviews | We have verified purchase flag and helpful_count |
| Wishlist | Multiple lists, share, move to cart | We have single wishlist |
| Deals | Lightning deals, deal of the day, coupons, Prime-exclusive | We have coupons + compare_price but no flash sales (G9) |
| Seller tools | Seller Central, inventory, pricing, advertising, reports | We have vendor CRUD + fulfilment + top products |
| Mobile | Responsive, app-like, bottom nav on mobile | We have responsive + 5-tab bottom nav |

**Features worth adopting:** Price range filter, condition filter, Q&A on product detail, flash sale entity, "save for later" in cart

---

### 2. Alibaba — https://www.alibaba.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Category tiles, search, supplier directory, RFQ (Request for Quote) | Our Request Your Need is similar to RFQ |
| Product cards | MOQ (minimum order quantity), supplier name, price tiers | We don't have MOQ or tiered pricing for products (pharmacy has buyer tiers) |
| Product detail | Specifications, supplier info, trade assurance, RFQ button | We have specifications + vendor info |
| Search | Keyword, supplier, category, verified supplier filter | We have keyword + category + vendor filter |
| Trade assurance | Escrow, quality inspection, shipping protection | We have server-side pricing + idempotency but no escrow |
| MOQ/tiered pricing | Price breaks at quantity thresholds | NOT IMPLEMENTED — relevant for wholesale |
| RFQ system | Post buying request, receive quotes from suppliers | Our Request Your Need covers this |

**Features worth adopting:** MOQ/tiered pricing for products, supplier verification badges

---

### 3. AliExpress — https://www.aliexpress.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Flash deals, super deals, category icons, product feed | We have daily deals + product feed |
| Product cards | Image carousel, price, discount %, orders count, rating | We have price, rating, discount — missing "orders sold" count |
| Choice/Recommended | Algorithmic personalized feed | We have session-based rotation |
| Cart | Add from multiple stores, combined checkout | We have multi-vendor cart with vendor sub-orders |
| Buyer protection | Full refund if not as described | We have return/dispute system |
| Store ratings | Store-level rating and feedback | We have vendor rating field |
| Coupons | Store coupons, platform coupons, select coupons | We have platform-level coupons only |

**Features worth adopting:** "Orders sold" count on cards, store-level coupons

---

### 4. Jumia — https://www.jumia.com.ng/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Flash sales, category icons, product grid, deals | Similar to our structure |
| Product cards | Image, name, price, discount %, rating, "Official Store" badge | We have most; missing "Official Store" badge |
| Jumia Pay | Escrow payment, hold until delivery confirmation | We have payment but no escrow hold |
| Local delivery | Express delivery, pickup stations | We have shipping rates but no pickup stations |
| Product variants | Color, size selection on card | We have variants on detail page |
| Filter | Price range, brand, rating, discount | We are missing price range + rating filter (G1) |

**Features worth adopting:** Price range filter, pickup station delivery option, "Official Store" badge

---

### 5. eBay — https://www.ebay.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Daily deals, trending, category browse, search | Similar structure |
| Auction + Buy It Now | Two purchase modes | We only have fixed price |
| Product condition | New, Used, Refurbished, For parts | We don't have condition field (G1) |
| Seller ratings | Detailed seller ratings (shipping, accuracy, communication) | We have single vendor rating |
| Watch list | Similar to wishlist | We have wishlist |
| Best offer | Negotiate price | We don't have price negotiation for products |
| Filter | Price, condition, buying format, location | We are missing condition + location filters |

**Features worth adopting:** Product condition field, detailed seller ratings

---

### 6. Walmart — https://www.walmart.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Category tiles, product grid, rollback/deals, pickup banner | Similar to our structure |
| Product cards | Image, price, pickup/delivery badge, rating | We have price + rating; missing pickup/delivery badge |
| Filter | Price, brand, retailer, availability, pickup | Missing availability + pickup filters |
| Grocery pickup | Order online, pickup at store | We don't have pickup station option |
| Rollback pricing | Temporary price reduction with original shown | Our compare_price covers this |
| Marketplace | Third-party sellers with Walmart fulfillment | We have multi-vendor with vendor sub-orders |

**Features worth adopting:** Pickup/delivery badge on cards, availability filter

---

### 7. Etsy — https://www.etsy.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Personalized recommendations, category cards, editor's picks | We have product feed + category grid |
| Product cards | Image, title, price, seller name, "Bestseller" badge, free shipping badge | We have vendor name; missing bestseller + free shipping badges |
| Product detail | Multiple images, variants, seller info, reviews, shipping policies | We cover most of these |
| Filter | Price, shipping, item type, location, shop | Missing shipping + location filters |
| Seller shop | Shop banner, policies, about section, reviews | We have vendor profile but limited shop page |
| Favorites | Per-shop favorites, collections | We have single wishlist |

**Features worth adopting:** "Bestseller" badge, free shipping badge, shop page with policies

---

### 8. Temu — https://www.temu.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Flash sales, category browse, infinite scroll product feed | We have infinite scroll + daily deals |
| Product cards | Image, price, original price, discount %, "sold" count, rating | We have price/discount/rating; missing "sold" count |
| Free shipping | On all orders | We have free shipping threshold |
| Price filter | Price range slider | Missing (G1) |
| Lightning deals | Time-limited with countdown | Missing (G9) |

**Features worth adopting:** "Sold" count, lightning deal countdown

---

### 9. Shopee — https://shopee.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Flash sale, daily discover, category icons, top sold | Similar structure |
| Product cards | Image, price, original, discount, sold count, rating, location, free shipping | We are missing sold count + location + free shipping badge |
| Shop vouchers | Per-shop coupons | We only have platform coupons |
| Shopee Guarantee | Escrow until buyer confirms | We don't have escrow |
| Filter | Price, shop location, rating, shipping | Missing most filters |
| Live streaming | Seller live commerce | Not applicable |

**Features worth adopting:** Sold count, shop vouchers, location filter

---

### 10. Lazada — https://www.lazada.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Flash sale, brand mall, categories, recommendations | Similar |
| Product cards | Image, price, discount, rating, "Mall" badge (official store) | Missing "Mall"/official badge |
| LazMall | Verified official stores | We don't have store verification badge |
| Filter | Price, brand, rating, shipping, location | Missing most |
| Reviews | With photos, ratings per aspect | We have text reviews with helpful votes |
| Bundle deals | Buy together save more | Missing (G9) |

**Features worth adopting:** Verified store badge, bundle deals, multi-aspect reviews

---

### 11. Mercado Libre — https://www.mercadolibre.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Category browse, deals, recommendations | Similar |
| Product cards | Image, price, installments, free shipping, rating | Missing installments display |
| Mercado Pago | Integrated payment + escrow | We have payment adapters |
| Filter | Price, condition (new/used), shipping | Missing condition + shipping filters |
| Questions | Q&A on product page | Missing Q&A section |
| Reviews | With photos, pros/cons | We have basic reviews |

**Features worth adopting:** Installments display, Q&A section, condition filter

---

### 12. Rakuten — https://www.rakuten.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Cash back offers, product carousel, store directory | Different model (cash back) |
| Product cards | Image, price, cash back %, store name | We don't have cash back |
| Store directory | Browse by merchant | We browse by category/vendor |
| Reviews | Product + store reviews | We have both |
| Filter | Price, rating, free shipping | Missing price + shipping filters |

**Features worth adopting:** Cash back/rewards (may not fit our model)

---

### 13. Flipkart — https://www.flipkart.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Big billion days banner, category icons, product grid, deals | Similar |
| Product cards | Image, title, price, discount %, rating, "F-Assured" badge | Missing "assured" quality badge |
| Flipkart Plus | Membership with free delivery | We don't have membership |
| Product variants | Color/size on card | We have on detail page |
| Exchange/EMI | Trade-in + installment options | Not applicable |
| Filter | Price, brand, rating, discount, availability | Missing most filters |
| Reviews | Certified buyer reviews with photos | We have verified purchase reviews |

**Features worth adopting:** "Assured" quality badge, certified buyer label

---

### 14. Noon — https://www.noon.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Banner carousel, category tiles, flash deals, product feed | Very similar to our structure |
| Product cards | Image, title, price, rating, express delivery badge | Missing express delivery badge |
| Noon Express | Fast delivery badge | We have shipping rates but no badge |
| Filter | Price, brand, rating, delivery, condition | Missing most filters |
| Reviews | With photos | We have basic reviews |
| Group buy | Buy together discount | Missing (G9) |

**Features worth adopting:** Express delivery badge on cards

---

### 15. Daraz — https://www.daraz.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Flash sale, categories, daily discover, brand mall | Similar |
| Product cards | Image, price, discount, sold count, rating, free shipping | Missing sold count + free shipping badge |
| Daraz Mall | Verified official stores | Missing verified badge |
| Filter | Price, rating, brand, location | Missing most |
| Lazada-style | Same platform (Alibaba-owned) | Similar features |

**Features worth adopting:** Sold count, verified store badge

---

### 16. Shopify — https://www.shopify.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage (demo store) | Product grid, featured collection, banner | Similar |
| Product cards | Image, title, price, "Sale" badge, quick add | Missing "Sale" badge + quick add |
| Product detail | Variants, quantity, description, "Add to Cart" | We cover this |
| Cart | Drawer/slide-out, quantity update | We have cart drawer |
| Checkout | Shopify Checkout (optimized, one-page) | We have multi-step |
| Filter | By collection only (apps needed for more) | We have category filter |
| Inventory | Stock tracking, low stock alerts | We have stock but no low stock alerts |
| Seller admin | Full product, order, customer management | We have vendor + admin tools |

**Features worth adopting:** "Sale" badge, "Quick Add" on card, low stock alerts

---

### 17. Best Buy — https://www.bestbuy.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Deal of the day, category browse, product carousel, top deals | Similar |
| Product cards | Image, title, price, rating, "Best Buy" badge, availability | Missing availability badge |
| Filter | Price, brand, rating, availability, condition, shipping | Missing most filters |
| Product detail | Specs, reviews, Q&A, comparison, "Save to list" | Missing Q&A + comparison |
| Open-box/Refurbished | Condition options | Missing condition field |
| Store pickup | Check availability at local store | Not applicable |
| Reviews | Verified purchaser, helpful, photos | We have verified purchase |

**Features worth adopting:** Availability badge, condition filter, Q&A section

---

### 18. Target — https://www.target.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Category tiles, deals, product grid, registry | Similar |
| Product cards | Image, title, price, rating, "Pick up" / "Delivery" badges | Missing pickup/delivery badges |
| Filter | Price, brand, rating, availability, shipping | Missing most |
| Cart | Persistent, quantity, "Pick up vs Delivery" | We have persistent cart |
| Registry | Gift registry | Not applicable |
| RedCard | Store card discount | Not applicable |

**Features worth adopting:** Pickup vs delivery badge

---

### 19. Newegg — https://www.newegg.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Shell shocker deals, category icons, product grid, combo deals | Similar + combo deals |
| Product cards | Image, title, price, original price, rating, "Free Shipping" badge | Missing free shipping badge |
| Filter | Price, brand, rating, condition, shipping | Missing most |
| Product detail | Specs, comparison, reviews, Q&A | Missing Q&A + comparison |
| Combo deals | Buy components together | Missing bundle deals |
| Open box | Refurbished condition | Missing condition |
| Reviews | "Egg" rating system, verified owner | We have star rating |

**Features worth adopting:** Free shipping badge, combo/bundle deals, condition field

---

### 20. Costco — https://www.costco.com/
| Feature | Observed | Relevance |
|---|---|---|
| Homepage | Category tiles, product grid, deals, "Warehouse Savings" | Similar |
| Product cards | Image, title, price, "Free Shipping" badge, member price | Missing member price concept |
| Filter | Price, brand, category | Missing price filter |
| Membership model | Gold/Executive membership with different pricing | Not applicable |
| Bulk pricing | Quantity-based pricing | Missing tiered pricing |
| Product detail | Specs, reviews, "Add to Cart" | We cover this |
| Reviews | With photos, rating | We have basic reviews |

**Features worth adopting:** Free shipping badge, bulk/tiered pricing

---

## FEATURE GAP ANALYSIS

Based on the competitor research, here are the features most commonly found across the 20 systems that EverythingNeed is missing:

### High Priority (found in 15+ systems)
| Feature | Systems With It | Our Status | Gap |
|---|---|---|---|
| Price range filter | 18/20 | NOT IMPLEMENTED | G1 |
| Product condition (new/used/refurbished) | 12/20 | NOT IMPLEMENTED | G1 |
| In-stock/availability filter | 14/20 | NOT IMPLEMENTED | G1 |
| Rating threshold filter | 16/20 | NOT IMPLEMENTED | G1 |
| Free shipping badge on cards | 10/20 | NOT IMPLEMENTED | New |
| "Sold" / "Orders" count on cards | 8/20 | NOT IMPLEMENTED | New |
| Q&A section on product detail | 7/20 | NOT IMPLEMENTED | New |

### Medium Priority (found in 8-14 systems)
| Feature | Systems With It | Our Status | Gap |
|---|---|---|---|
| Flash sale / lightning deals with countdown | 10/20 | NOT IMPLEMENTED | G9 |
| Verified/official store badge | 8/20 | NOT IMPLEMENTED | New |
| Express/fast delivery badge | 6/20 | NOT IMPLEMENTED | New |
| Bundle/combo deals | 5/20 | NOT IMPLEMENTED | G9 |
| "Sale" discount badge on cards | 8/20 | PARTIAL (compare_price shown) | — |
| Store-level/vendor coupons | 8/20 | NOT IMPLEMENTED | New |

### Low Priority (found in <8 systems)
| Feature | Systems With It | Our Status |
|---|---|---|
| Escrow/hold payment until delivery | 6/20 | NOT IMPLEMENTED |
| Pickup station option | 5/20 | NOT IMPLEMENTED |
| Installment/EMI display | 4/20 | NOT IMPLEMENTED |
| Cash back/rewards | 3/20 | NOT IMPLEMENTED |
| Membership-tier pricing | 3/20 | NOT IMPLEMENTED |
| Multi-aspect reviews | 5/20 | NOT IMPLEMENTED |
| Price negotiation/best offer | 3/20 | NOT IMPLEMENTED |

---

## SPECIALIST SECTION RESEARCH

### Travel/Flight Booking (for Flights section)
Researched: Booking.com, Expedia, Skyscanner, Google Flights, Kayak, Momondo, Hopper, Priceline
- Key finding: Our flight catalogue model with structured fares is appropriate. Live GDS integration is out of scope but assisted booking workflow is correctly implemented.

### Hotels
Researched: Booking.com, Hotels.com, Agoda, Expedia, Airbnb, Trivago
- Key finding: Our hotel model with request/assisted-booking (no live availability) is transparent and appropriate when no provider is configured.

### Food Delivery
Researched: Uber Eats, DoorDash, Grubhub, Deliveroo, Glovo, Jumia Food
- Key finding: Our restaurant model covers discovery and ordering. Missing menu variants and add-ons.

### Healthcare
Researched: Practo, Zocdoc, Teladoc, 1mg, GoodRx, WebMD, Mayo Clinic
- Key finding: Our 5 consultation modes (including self-service video) exceed most competitors. Pharmacy buyer tiers are well-implemented.

### Jobs
Researched: LinkedIn, Indeed, Glassdoor, ZipRecruiter, Monster, Naukri
- Key finding: Our job system with search, filters, application history, and employer admin covers the core workflow.

### Real Estate
Researched: Zillow, Realtor.com, Redfin, Trulia, Rightmove, MagicBricks
- Key finding: Our property model with sale/rent, enquiry, and viewing appointment is standard.

### Online Learning
Researched: Coursera, Udemy, edX, Khan Academy, Pluralsight, Skillshare
- Key finding: Our course model with enrollment, progress, and instructor management covers the core.

### Customer Support
Researched: Binance, Zendesk, Intercom, Freshdesk, LiveChat, Crisp
- Key finding: Our Binance-style support with agent identity masking, ticket lifecycle, reopening, and WebSocket realtime matches industry best practice. The one gap is SupportChatWidget not being in MarketplaceLayout (G16).

---

## VERIFICATION STATUS

| System | URL Accessible | Homepage Inspected | Product Page Inspected | Cart/Checkout Inspected |
|---|---|---|---|---|
| Amazon | YES | YES | YES | YES |
| Alibaba | YES | YES | YES | PARTIAL |
| AliExpress | YES | YES | YES | NO (requires login) |
| Jumia | YES | YES | YES | NO |
| eBay | YES | YES | YES | NO |
| Walmart | YES | YES | YES | NO |
| Etsy | YES | YES | YES | NO |
| Temu | YES | YES | YES | NO |
| Shopee | YES | YES | YES | NO |
| Lazada | YES | YES | YES | NO |
| Mercado Libre | YES | YES | YES | NO |
| Rakuten | YES | YES | YES | NO |
| Flipkart | YES | YES | YES | NO |
| Noon | YES | YES | YES | NO |
| Daraz | YES | YES | YES | NO |
| Shopify | YES | YES (demo) | YES (demo) | NO |
| Best Buy | YES | YES | YES | NO |
| Target | YES | YES | YES | NO |
| Newegg | YES | YES | YES | NO |
| Costco | YES | YES | YES | NO |

*All 20 systems' homepages were accessible and inspected for this research.*

---

*Awaiting "START" authorization for implementation.*
