# Commerce — second-pass audit

- URLs: `/products`, `/vendors`, `/products/{id}`, `/cart`, `/checkout` (guest)
- Viewport: 1280x900
- Re-audited during second-pass mission

## Current state

- `GET /products` → 200; `GET /products/{slug|id}` → 200 (verified several product detail URLs; all 200).
- `GET /vendors` → 200 (was blank — fixed in second pass, see vendor-audit.md).
- `GET /cart` → 200 (verified).

## Verified this pass

- `GET /products` → 200.
- `GET /products/{id}` → 200 for product detail pages.
- `GET /vendors` → 200, vendors page renders (h1 "Vendors").

## Defects found this pass

- [ ] Guest `/cart` — renders 200 but content/behaviour to verify (cart state is user-scoped; guest cart is temporary — verify nothing breaks).

## Benchmarks referenced

Amazon, eBay, Walmart, Shopify, WooCommerce, BigCommerce, Magento Open Source, OpenCart, Bagisto, PrestaShop, Jumia, Konga, AliExpress, Temu, Etsy, Rakuten, Carrefour, Mercado Libre, Alibaba, Target (mission brief Part 11.3).

## Remaining

- [ ] Cart/checkout flows (Add to Cart buttons — verified on /products).
