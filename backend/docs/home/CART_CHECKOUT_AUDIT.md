# CART & CHECKOUT AUDIT
## READ-ONLY Audit of Commerce Cart and Checkout Implementation
**Audit Date:** November 12, 2026

---

## 1. CART IMPLEMENTATION

### Entity Architecture
| Entity | File | Table |
|---|---|---|
| Cart | `Modules/Checkout/Entities/Cart.php` | `carts` |
| CartItem | `Modules/Checkout/Entities/CartItem.php` | `cart_items` |
| Coupon | `Modules/Checkout/Entities/Coupon.php` | `coupons` |
| ShippingRate | `Modules/Checkout/Entities/ShippingRate.php` | `shipping_rates` |
| InventoryReservation | `Modules/Inventory/Entities/InventoryReservation.php` | `inventory_reservations` |

### Cart Controller
**File:** `Modules/Checkout/Http/Controllers/CartController.php`

### Persistence Model
- **DB-backed**: One Cart per user via `firstOrCreate(['user_id' => Auth::id()])`
- **No session/cookie cart**: Cart requires authentication (`auth:sanctum` middleware)
- **Cross-device persistence**: Cart survives across sessions and devices (DB-backed)

### Operations Audit

| Operation | Endpoint | Server-Side Validation | Stock Check | Price Source |
|---|---|---|---|---|
| Show cart | `GET /api/cart` | — | Per-item availability computed | Server recompute |
| Add item | `POST /api/cart/items` | product_id (uuid), variant_id (nullable), quantity (1-1000) | `reservedByOthers()` check | Variant.price or Product.price |
| Update item | `PUT /api/cart/items/{id}` | quantity (1-1000) | `reservedByOthers()` check | Server recompute |
| Remove item | `DELETE /api/cart/items/{id}` | — | Reservation sync | — |
| Clear cart | `DELETE /api/cart` | — | Release all reservations | — |
| Apply coupon | `POST /api/cart/coupon` | code, lockForUpdate on coupon row | — | Server-side discount compute |

### Security Features
- **Server-authoritative pricing**: Unit price resolved from DB (variant or product), never from client
- **Stock validation**: Uses `InventoryReservation::reservedByOthers(productId, userId)` to compute available stock
- **Overselling prevention**: Available = stock - other users' active reservations
- **Duplicate merge**: Same product + variant → increment quantity
- **Vendor status check**: `isAcceptingOrders()` flag on vendor
- **Cross-domain cart**: Falls back to `Medicine` entity for pharmacy items

### Inventory Reservation System
- **TTL**: 30 minutes (`MINUTES_TO_LIVE = 30`)
- **Scope**: `reservedByOthers(productId, userId)` — sum of active reservations by OTHER users
- **Sync**: `syncReservations()` — one row per cart product, refreshed TTL, hard-removes stale rows
- **Release**: On order placement, all user's reservations for ordered products are hard-deleted

### Computed Totals (show endpoint)
| Field | Source |
|---|---|
| Subtotal | Sum of (unit_price × quantity) for all items |
| Discount | From applied coupon (capped at subtotal) |
| Shipping | `ShippingService::calculate(max(0, subtotal - discount))` |
| Tax | `CommerceTax::amount(taxable)` |
| Total | subtotal - discount + shipping + tax |
| Per-item availability | stock - reservedByOthers |
| Vendor summary | isAcceptingOrders flag |
| Estimated delivery | From shipping provider's advertised window |

### Gaps Identified
1. **No guest cart**: Requires authentication — guests cannot add to cart
2. **No guest/auth cart merge**: Since no guest cart exists, no merge logic
3. **No CartPolicy**: Authorization via middleware only (G11)
4. **No variant change in cart**: Must remove and re-add with different variant

---

## 2. CHECKOUT IMPLEMENTATION

### Flow Architecture
The checkout flow is distributed across modules:
1. **Cart** (CartController) — user builds cart, applies coupon
2. **Place Order** (ProductOrderController::store → PlaceProductOrder action)
3. **Payment** (PaymentController::charge)

There is **no single CheckoutController** — the flow is orchestrated through the `PlaceProductOrder` action.

### Order Placement Action
**File:** `Modules/Orders/Actions/PlaceProductOrder.php`

### Transaction Flow (all within `DB::transaction()`)

| Step | Operation | Lock | Validation |
|---|---|---|---|
| 1 | Idempotency check | — | Existing order by user_id + idempotency_key |
| 2 | Lock products | `Product::lockForUpdate()` | is_active check |
| 3 | Lock variants | `ProductVariant::lockForUpdate()` | active + belongs to product |
| 4 | Decrement stock | — | Quantity vs available |
| 5 | Server-side pricing | — | variant.price or product.price |
| 6 | Coupon validation | `Coupon::lockForUpdate()` | expiry, max_uses, per_user, categories, products |
| 7 | Coupon increment | — | used_count++ |
| 8 | Shipping | — | ShippingService::calculate() |
| 9 | Tax | — | CommerceTax::amount() |
| 10 | Order creation | — | Order number EN-{uniqid()}, status pending |
| 11 | Order items | — | Server-computed pricing |
| 12 | Vendor sub-orders | — | Group by vendor_id |
| 13 | Order tracking | — | Initial entry with ETA |
| 14 | Release reservations | — | Hard-delete user's InventoryReservation rows |
| 15 | Clear cart lines | — | Remove ordered product/variant lines |
| 16 | Dispatch event | — | OrderPlaced::dispatch() |

### Idempotency
- **Key**: `idempotency_key` on Order entity
- **Partial unique index** on `(user_id, idempotency_key)`
- **Race condition handling**: Catches `QueryException` SQLSTATE 23505 (unique violation) — returns winner's order
- **Zero side effects on duplicate**: If found, returns original order without stock movement or coupon use

### Payment Adapters
**File:** `Core/Services/Gateways/GatewayDriverResolver.php`

| Driver | Status | Notes |
|---|---|---|
| `manual` | VERIFIED | Admin-marked payments |
| `stripe` | VERIFIED | Webhook signature verified |
| `paypal` | VERIFIED | Configured |
| `paystack` | VERIFIED | Webhook signature verified |
| `mock` | VERIFIED | Local/testing only, disabled in production unless `payments.allow_mock_in_production` |

### Payment Security
- **No raw card storage**: Never stores card details
- **Server-side verification**: Payment status verified via webhook + server charge
- **Encrypted metadata**: `gateway_response` and `metadata` cast as `encrypted:array` (AES-256-GCM)
- **Webhook forgery prevention**: Signature verification tested (ApiHardeningTest)
- **Replay prevention**: Idempotency keys prevent double-charge
- **Fail closed**: Unknown driver throws exception

### Shipping
**File:** `Core/Services/ShippingService.php`

| Feature | Implementation |
|---|---|
| Rate calculation | Cheapest active rate from `shipping_rates` table |
| Free shipping | When subtotal >= `free_shipping_min_subtotal` |
| Estimated days | Minimum `estimated_days` across active rates |
| No rates configured | Returns 0.00 |

### Tax
**File:** `Core/Support/CommerceTax.php`

| Feature | Implementation |
|---|---|
| Rate source | `config/commerce.php` |
| Jurisdiction | `TaxService` if configured |
| No rate configured | Returns 0 |

---

## 3. ORDER LIFECYCLE

### Order Entity
**File:** `Modules/Orders/Entities/Order.php`

### Status State Machine
```
pending → paid → confirmed → processing → shipped → delivered → completed
                                                              ↓
                                              cancelled / refunded / returned
```

- **Forward-only**: Can only advance through ORDER sequence
- **Outcomes reachable from any active state**: cancelled, refunded
- **`paid` is provider-owned**: Only payment gateway transitions to paid
- **`settableFrom`**: Excludes 'paid' from manual transitions

### Order Item Snapshot
- Product name, variant name, quantity, unit_price, total_price all **snapshotted at order time**
- Protects against price changes after order

### Vendor Sub-Orders
- Each order split by `vendor_id` into `VendorOrder` entries
- Vendor can: accept → ship → deliver
- Parent order status rolls up when all vendor legs reach same stage
- Commission recorded on deliver

### Tracking
- `OrderTracking` entries with status, message, estimated delivery, location
- Initial entry created at order placement with ETA

### Cancellation
- Restores stock (increments product/variant stock_quantity)
- Cancels all vendor orders
- Creates tracking entry
- Dispatches `OrderCancelled` event
- Requests refund if paid

### Returns and Refunds
| Entity | Flow |
|---|---|
| ReturnRequest | Customer creates → Admin decides (approve/reject) |
| Refund | Customer requests → Admin reviews → Completed/Rejected |
| Dispute | Customer opens → Admin resolves (award/split/refund) |

---

## 4. TEST COVERAGE

| Test File | Tests | Coverage |
|---|---|---|
| CartApiTest | 6 | Guest 401, server pricing, merge, totals, coupon, remove/clear |
| ExtendedCouponTest | 3 | Per-user limit, category-restricted, product-restricted |
| CommerceHardeningTest | 5 | Stock cap, coupon counting, discount recompute, vendor status, cart clear |
| WaveGCartVariantTaxTest | 5 | Cart totals, variant pricing, variant stock, paused vendor, inactive variant |
| ProductOrderTest | 7 | Place order, insufficient stock, pay, vendor lifecycle, cross-vendor blocked, cancel restores stock, IDOR |
| OrderIdempotencyTest | 3 | Same key returns original, different keys, no key |
| CommerceJourneyTest | 2 | Full chain, cross-vendor/stranger blocked |
| WaveQSecurityTest | 4 | Cross-user denied, cross-vendor denied, server totals, payment replay |
| ApiHardeningTest | 3 | Stripe webhook bad sig, valid sig, replay |

### Test Gaps
- No test for checkout with empty cart
- No test for checkout with expired coupon at order time
- No test for ReturnRequestController lifecycle
- No test for DisputeController lifecycle
- No test for PaymentController::refund / requestRefund
- No test for vendor order rollup logic exhaustively

---

## 5. SUMMARY

| Area | Status | Rating |
|---|---|---|
| Cart operations | Complete (auth-only) | 9/10 |
| Stock validation | Complete with reservations | 10/10 |
| Server-side pricing | Complete | 10/10 |
| Coupon system | Complete with restrictions | 9/10 |
| Order placement | Complete with idempotency | 10/10 |
| Payment adapters | 4 drivers, webhook verified | 9/10 |
| Order lifecycle | Complete state machine | 10/10 |
| Vendor fulfilment | Complete with rollup | 9/10 |
| Returns/refunds | Complete workflow | 8/10 |
| Security | Comprehensive | 9/10 |
| Test coverage | Strong | 8/10 |
| **Overall** | **Production-ready** | **9.1/10** |

### Critical Gaps Requiring Implementation
1. Guest cart support (not implemented, may not be needed if auth is required for all commerce)
2. CartPolicy for policy-level testing (G11)
3. Throttle on order creation (G13)

*Awaiting "START" authorization.*
