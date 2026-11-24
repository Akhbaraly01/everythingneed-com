# Healthcare — Deep Audit (Second-Pass)

- URL: `http://127.0.0.1:8000/healthcare/consultations` (authenticated; guest → redirect to login)
- Viewport: 1280x900
- 2026-11-21 (Playwright, `tmp_locpick2.cjs`/`tmp_locpick3.cjs`)

## Rendered (verified)

- h1: "Consultations" — page renders (guest: redirects to login).
- Five modes: Physical at Center, Virtual at Center, Physical at Home, Virtual at Home, Self Services — present in UI code (`Consultations.tsx` MODES).

## API checks

- `GET /api/health/centers` → 200 — centers render in the center selector. **Note**: seeded facility addresses are Ghanaian (e.g., "Accra Central Medical Center", city: Accra) — platform seeded data is Ghana-based.
- 401 on `/api/transport/bookings` for guests — expected (auth-protected group).

## Physical at Center availability bug

- Repro attempted: page renders; selectors: center select, doctor select, calendar. Not reproduced via quick API/JS checks — **open item**.
- Client-side: `loadCalendar()` fetches availability after doctor selection (`Consultations.tsx` — searches showed `api.get('/api/health/...')` only for centers; availability via another endpoint).

## Defects found

- [ ] Physical at Center: availability/search error after selecting a center — repro + trace pending (DB: check healthcare_centers/availability tables for bugs).
- [ ] Accra-based seed data shown as default locations (location display issue — user reported "Ghana" appears; code has no hardcoded Ghana default; seed data is Ghanaian).

## Benchmarks (Part 4.2)

Zocdoc, Doctolib, Practo, Halodoc, Vezeeta, Teladoc, Amwell, MDLIVE, Ada Health, 1MG, Netmeds, PharmaEasy, GoodRx, mPharma, NHS, Healthdirect, Mayo Clinic, Cleveland Clinic, Doxy.me, SimplePractice.

## Evidence

- `tmp_needs_deep_audit.json` — Needs phase A
- `tmp_needs_deep.cjs`
