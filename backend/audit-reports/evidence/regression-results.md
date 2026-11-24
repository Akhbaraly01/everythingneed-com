# Second-Pass Deep Audit — Regression Results (Update)

- Date: 2026-11-21
- Viewport: 1280x900, guest/superadmin sessions as noted

## Page audit results (second pass, this update)

| Page | Status | Key findings |
|---|---|---|
| HOME (`/`) | Verified | Guest renders; 66 product cards; See More wired; `/api/home/feed` 200 (meta: current_page=1, last_page=2, total=55). |
| NEEDS (`/needs`) | Audited | Renders (h1 "Needs", ~9,810 chars). 30 links/20 buttons/10 inputs. Direct reload works. Client-nav from `/` — see open item (timing/navigation). |
| LEARN (`/learn`) | Audited | Renders (h1 "Learn New Skills & Advance Your Career", ~2,550 chars). |
| HEALTHCARE (`/healthcare`) | Audited | Renders (h1 "Healthcare at Your Doorstep", ~1,440 chars). |
| ACCOUNT (`/account`) | **Authenticated audit passed** | Superadmin login works (session cookie). Dashboard renders: h1 "Super Admin", bodyLen ~1,024, 40 links. Account nav verified — Orders 0, Wishlist 0, Wallet $0.00, Bills, Financial Services (1857), Payment Methods (1791), Identity Verification (1974), Support Tickets (1585), My Addresses (1561), My Bookings (1600), My Reviews (1529), My Applications (1554). |
| JOBS (`/jobs`) | Audited | Renders (h1 "Jobs", ~2,070 chars). |
| MERCHANT (`/vendors`) | **Fixed** | /vendors was blank (TypeError: reading 'total'). Root cause: `resources/js/pages/vendors/Index.tsx` read `vendors.meta.*` but `VendorsPageController` passes raw Laravel paginator (no `meta` wrapper — Laravel 12 `LengthAerialPaginator::toArray()` has top-level `total`/`current_page`/`last_page`). Fix: normalized prop (`meta = vendors.meta ?? {...}`), `npm run build`. Verified: h1 "Vendors", bodyLen 1655, no errors. |
| COMMERCE (`/products`, `/cart`, `/vendors`) | Audited | `/products` 200; `/cart` 200; `/vendors` fixed (above). `/checkout` → 404 (real checkout route: `/orders/checkout`; `/pharmacy/checkout` redirects to `/pharmacy/cart`). |
| ADMIN (`/admin/dashboard`) | **Authenticated audit passed** | Admin dashboard renders: h1 "Administration Dashboard", bodyLen ~4,067, 40 links, 25 buttons, 6 inputs. Admin nav verified — /admin/users (Manage Users, 14533), /admin/rbac (Admin - RBAC, 21153), /admin/analytics (Admin Analytics), /admin/reports (Admin Reports, 1192), /admin/products (Manage Products, 5009), /admin/categories (Admin · Categories, 1234). |

## Global systems

- **Location system**: picker code path reviewed (`LocationPicker`, `geo_gate.ts`, `geo_api.ts`, `GeoStore.php`) — uses browser Geolocation API + `POST /api/geo/real` (Google + BigDataCloud + offline nearest-city). Runtime: on `/healthcare/consultations` (authenticated) the page renders (h1 "Consultations") but the "Use my location" button is not mounted on the initial page (picker mounts in the booking flow at Consultations.tsx:739). No hardcoded Ghana default found. Not a confirmed defect yet — runtime test of the mounted picker pending.

## Remaining todos (honest status)

1. **LocationPicker runtime test** — mount point is the booking flow (`Consultations.tsx:739`, also `HomeVisit`, `LabBooking`, `ServiceRequests`, `Register`); test "Use my location" with geolocation = Nigeria.
2. **Needs client-nav** — `/needs` direct reload renders; client-nav from `/` — inconsistent results across runs; recommend one more verification pass.
3. **Full user journeys** — checkout at `/orders/checkout`, application forms (notices/tickets), 499s? pending on key pages.
4. **Admin RBAC enforcement tests** — verify admin-only endpoints 403 for non-admins.
5. Re-run final regression; update regression-results.md.
