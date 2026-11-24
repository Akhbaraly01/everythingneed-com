# EverythingNeed — Re-Test Master Plan (Second Master Pass)

Re-test everything, one page at a time. Do NOT trust previous reports; verify with live Playwright/HTTP tests. Each item: navigate → verify h1 + bodyLen + console errors → click/interact where required → mark ✅/⚠/❌.

## Phase A — Route re-sweep (all 36 baseline URLs)
Run `tmp_masterplan_baseline.cjs` again:
- [ ] Result: expected 36/36 OK (any deviation documented in `regression-results.md`).
- Note `/healthcare/do doctors` timeout note from last run.

## Phase B — Page-by-page deep re-verify
One page at a time, evidence to `audit-reports/evidence/re-test-*.md`:
- [ ] HOME: See More defect re-test (`tmp_home_see_more.cjs` again); mobile viewport check.
- [ ] NEEDS: `/needs` nav clicks (15 links) — statuses recorded.
- [ ] HEALTHCARE: `/healthcare/consultations` console errors — re-check any JS errors.
- [ ] ACCOUNT (authenticated): re-verify /account dashboard sections are populated with data (Orders, Wishlist, Wallet, KYC).
- [ ] ADMIN (authenticated): re-verify dashboard + 6 admin routes render data.
- [ ] COMMERCE: `/products` product cards clickable → 200; `/vendors` real data (vendors list length).
- [ ] OTHER MODULES: building, hotels, food, flights, agri, properties — interactable CTAs.
- [ ] WALLET: `/wallet` authenticated — data renders (wallet balance/ledger).

## Phase C — Key API re-checks
- [ ] `GET /api/home/feed` → 200, total>0.
- [ ] `GET /api/health/centers` → 200.
- [ ] `GET /api/transport/bookings` guest → 401 (by design).
- [ ] `GET /api/products?page=2` → 200.

## Phase D — Interactive re-tests (Playwright)
- [ ] `/needs` — click first 8 nav links — verify destinations.
- [ ] `/products` — click first 3 product cards → verify /products/{id} 200.
- [ ] `/healthcare/consultations` — verify page loads (authenticated).

## Phase E — Deviations & fixes
- [ ] Document any ✅/⚠/❌; fix critical ones; rebuild.

## F. Final regression & report
- [ ] Update `final-master-report.md` with re-test results (real numbers).
- [ ] Cleanup temp scripts.

## Rules
- Re-test ≠ trust previous evidence. Use Playwright MCP server or the local node scripts.
- Evidence before marking complete.
- Preserve layout/UI — document, don't redesign.

## Next
Start with Phase A (route re-sweep).
