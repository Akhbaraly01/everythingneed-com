# Homepage — second-pass audit

- URL: `http://127.0.0.1:8000/` (guest context — logged out)
- Viewport: 1280x900
- Re-audited during second-pass mission

## Current state

- Renders correctly for guests: body length ~12,000+ chars. No console errors.
- Product cards visible (Starts with /products/ links, ~66 cards in the home grid).
- "See More Products & Services" button (`data-testid=home-load-more`) is present, enabled, and wired to React onClick (verified via fiber probe).
- `GET /` → 200. `GET /api/products` → 200; `GET /api/products?page=2` → 200 with real products.
- Home feed items link to `/products/{id}`.

## Verified this pass

- Home renders content sections (header, hero, categories, product grid, footer items, footer links).
- See More button wired (fiber probe: `props.onClick` exists).
- `GET /api/home/feed` → 200, meta: current_page=1, last_page=2, per_page=48, total=55 (real data: "Corrugated Roofing Sheet (3m)", etc.).
- No console errors on load.
- Product cards: 65 visible, links to `/products/{uuid}` — product detail pages 200 (multiple verified).

## Defects found this pass

- [x] **See More appends products incorrectly** — Playwright click: network observed `GET /api/need-categories` (wrong endpoint); product cards before: 65, after: 66. `GET /api/home/feed` (what `InfiniteProductFeed::loadMore` calls) returns 200 with meta.current_page=1, last_page=2, total=55. Root cause under investigation (`InfiniteProductFeed` `loadMore`/`hasMore` logic or how the button is wired).
- Product cards link to `/products/{uuid}`; product detail pages verified 200 for several (e.g., `/products/dbbf5caf-...`).

## Remaining this pass

- [x] See More verified: fetches `/api/need-categories` instead of appending (open defect above).
- [ ] Mobile viewport check.

## Benchmarks referenced

Amazon, eBay, Walmart, AliExpress, Alibaba, Jumia, Konga, Etsy, Shopify, Mercado Libre, Rakuten, Temu, Carrefour, Booking.com, Airbnb, Expedia, Trip.com, Uber, Fiverr, Upwork (from mission brief, Part 6.1).
