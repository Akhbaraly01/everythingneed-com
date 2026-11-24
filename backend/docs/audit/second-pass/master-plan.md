# EverythingNeed — Master 4-Hour Plan (Second Pass, 2026-11-21)

Autonomous work plan. Each module completes: inspect → verify live → fix/implement → retest → write audit evidence. Timebox: 4 hours total; prioritize modules in master-prompt order.

## 0. Setup (30 min)
- [ ] Baseline: Playwright run of all primary routes (guest + admin) — `tmp_masterplan_baseline.cjs`.
- [ ] Write `docs/audit/second-pass/master-plan.md` (this file) — final todo list + status table.
- [ ] Check React build pipeline: `npm run build` available (vite) — rebuild after any source change.

## 1. NEEDS — Phase A: Deep audit + fixes (60 min)
- [ ] Inventory all Needs routes (rg routes\web.php) — fix wrong/missing routes.
- [ ] Playwright: navigate all Needs routes (guest): /needs, /needs/create, /needs/providers, /needs/cost-guides, /needs/categories/{slug}, /needs/requests (admin?), admin needs pages.
- [ ] Fix: client-nav to /needs blank defect (repro first).
- [ ] Verify /needs/create form renders; verify its fields.
- [ ] Playwright: clickable inventory on /needs page; click every category card → destination 200.
- [ ] Write `audit-reports/evidence/needs-deep-audit.md`.

## 2. HEALTHCARE — Phase A: Deep audit + fix Physical-at-Center (60 min)
- [ ] Repro the reported "Physical at Center" availability error (Playwright + DB inspect).
- [ ] Trace frontend → backend → DB; root cause.
- [ ] Fix root cause; rebuild; retest.
- [ ] Inventory routes: /healthcare, /healthcare/bookings, /healthcare/bookings/home-visit, /healthcare/bookings/others, /healthcare/consultations, /healthcare/appointments, /healthcare/doctors, /healthcare/pharmacy, /healthcare/lab, /healthcare/records.
- [ ] Write `audit-reports/evidence/healthcare-deep-audit.md`.

## 3. HOME — Phase A: improvements (30 min)
- [ ] Verify See More appends products (non-headless click if possible).
- [ ] Improve: mobile viewport check, check rail links.
- [ ] Write/update `home-audit.md`.

## 4. ACCOUNT — Phase A: deep subflows (40 min)
- [ ] Authenticated: orders detail, security page, addresses CRUD.
- [ ] Fix anything broken.
- [ ] Write/update `account-audit.md`.

## 5. LEARN — Phase A: deep verification (30 min)
- [ ] Student journey: courses list → course detail → progress; instructor check.
- [ ] Write `learn-audit.md`.

## 6. JOBS — Phase A: deep verification (30 min)
- [ ] employer profile, listing, admin moderation routes exist?
- [ ] Write `jobs-audit.md`.

## 7. WALLET & FINANCIAL — Phase A (30 min)
- [ ] Verify wallet/ledger routes render (guest + admin).
- [ ] Write `wallet-audit.md`.

## 8. OTHER MODULES — Phase A: building, hotel, food, rides, agri, real estate, requests — one page each (90 min)
- [ ] Each: inventory routes, Playwright render check, fix obvious breakages, write audit evidence.

## 9. ADMIN & PLATFORM — Phase A (40 min)
- [ ] RBAC enforcement tests (admin routes 403 for non-admin users).
- [ ] Admin dashboard real data tests.
- [ ] Write `rbac-audit.md`, `platform-audit.md`.

## 10. FINAL REGRESSION (60 min)
- [ ] Full route regression script (all pages, guest + admin): status + h1 + bodyLen + console errors.
- [ ] Rebuild final. Write `final-master-report.md` (update).

## Time budget summary (approx)
- Setup: 30
- Needs: 60
- Healthcare: 60
- Home: 30
- Account: 40
- Learn: 30
- Jobs: 30
- Wallet/Financial: 30
- Other modules: 90
- Admin/Platform: 40
- Regression: 60
- Total: ~530 min ≈ 8.8h — compress later modules (skip fixes, document as open).

## Rules for this pass
- Only claim verified; write evidence files.
- Fix root causes, not symptoms.
- Rebuild after frontend changes (app loads /build).
- Preserve existing UI.
- Start NOW. Next action after setup: Needs deep dive.
