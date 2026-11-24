# Needs — Deep Audit (Second-Pass)

- Guest context, viewport 1280x900, 2026-11-21 (Playwright, `tmp_needs_deep.cjs`)

## Guest-visible pages — rendered

| Route | Status | h1 | bodyLen | Notes |
|---|---|---|---|---|
| `/needs` | 200 | Needs | 9,811 | Full page: categories, accordion, service strip, CTA, rails |
| `/needs/cost-guides` | 200 | Cost Guides | 1,546 | Cost guide pages render |
| `/needs/transportation` | 200 | Transportation | 1,895 | Service page |
| `/needs/home-cleaning` | 200 | Home Cleaning | 2,221 | Service page |
| `/transportation` | 200 | Transportation | 2,775 | Top-level service page |

## Auth-protected pages — redirect to /login for guests (expected)

- `/needs/create` (render "Request Your Need" for authenticated users)
- `/needs/providers`, `/needs/my-needs`, `/needs/history`, `/needs/request`

## Errors found

- `http401: /api/transport/bookings?per_page=10` on `/transportation` page (guest). Route is registered in an auth middleware group in `Modules\Rides\Routes\api.php` — expected 401 for guests. Fix applied to controller (guest-safe query) for when route is relaxed; documented as expected behavior.

## Defect: client-nav from `/` to `/needs` — inconsistent (not navigated in latest repro; direct reload works)

## Benchmarks (Part 4.1)

TaskRabbit, Thumbtack, Angi, Houzz, Fiverr, Upwork, Freelancer, PeoplePerHour, Guru, Truelancer, Jiji.ng, Jumia, Konga, IndiaMART, Alibaba, Made-in-China, Procore, Field Nation, WorkMarket, Faire (from master prompt).

## Evidence files

- `tmp_needs_deep_audit.json` — full status/h1/bodyLen table
- `needs-audit.md` (first pass)
