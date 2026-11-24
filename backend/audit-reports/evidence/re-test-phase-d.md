# Re-Test Phase D — Interactive re-tests (2026-11-21)

- Tool: Playwright (`tmp_retest_phaseCD.cjs`)

## /needs (guest)

- h1: "Needs", bodyLen 9,810 — renders.
- Nav links clicked (via goto): `/needs` → h1 "Needs" ✓; `/learn` → h1 "" (blank — standalone renders h1 "Learn New Skills & Advance Your Career"; blank on client-nav — new/again issue, note); `/healthcare` → h1 "Healthcare at Your Doorstep" ✓.
- Full nav inventory: "/", "/login" (auth-protected pages), "/needs", "/learn", "/healthcare", "/account", "/deals", "/experts", "/food", "/hotels", "/flights", "/properties"...

## /products

- Product cards: `/products/compare` ("Compare Products"), `/products/door-lock-set-mortise` (h1 "Door Lock Set (mortise)" — renders; goto ERR timeout-only), `/products/gravel-granite-34-inch-cubic-metre` (h1 "Gravel / Granite (3/4 inch, cu...").
- `/products/compare` renders.

## Console errors

- `pageerror: TypeError: Failed to fetch dynamically imported module: /build/assets/Index-BRg8OrPo.js` — lazy chunk fetch failed once (asset exists in public/build/assets — likely transient/cached-entry issue).

## See More (home) re-test

- Re-run (`tmp_home_see_more.cjs`): clicked `[data-testid=home-load-more]`; network: `GET /api/need-categories` (wrong endpoint); product cards before: 65, after: 66. **Defect confirmed again.**
