# RBAC ROLES & ACCESS UI — IMPLEMENTATION PLAN
(custom roles + reversible permission revocation)

Status: implemented on 2026-10-19. Validation evidence lives in
`docs/testing/RBAC_ROLES_ACCESS_VALIDATION_PLAN.md`.

---

## 1. Goal

Rebuild the admin console page at `/admin/rbac` so a super admin can:

1. See every canonical role as a card: name, Core badge, holder count,
   permission chips ("+N more"), Manage action (reference layout, restyled
   with the project's existing design system — tokens, fonts, light+dark).
2. Create custom roles from a top-right **Create role** button (name, slug,
   description, permission picker) and delete them safely.
3. Grant or revoke any permission at any time, where revocation is
   **reversible**: the denied state is persisted, so "reduce access without
   removing it" never destroys the grant definition; a denied chip can be
   restored in place.
4. Save a whole role's permission delta in one atomic bulk action (single
   audit entry, single cache flush) instead of per-permission requests.
5. Reset a canonical role back to its seeded defaults with one click.

Everything is responsive (single column <=640px, two columns >=1024px;
verified at 375/834/1280 viewports in the e2e suite).

## 2. Authorization scope decision (documented, deliberate)

- **Permissions are the single authority (Phase 1, completed 2026-10-20).**
  Every admin console page and admin API now uses `permission:` middleware;
  `AdminPolicy` delegates to `User::hasPermission()` (only `viewDashboard`
  keeps a role list, as a documented exemption). Console navigation, the
  route gates, `WorkspaceResolver` hrefs and the RBAC matrix therefore agree
  by construction.
- Consequences for custom-role users: a custom role opens exactly the pages
  its permissions cover, and revocation removes the page, the nav entry and
  the API on the next request. `role:super_admin` remains on `/admin/rbac`
  and the RBAC write APIs only (core-role management stays core-only).
- Deliberate tightenings that fell out of permission truth: `moderator` lost
  returns-decide (`orders.orders.refund`) and the refunds queue; roles
  holding `orders.orders.view` gained read-only orders/disputes/returns
  surfaces; `finance_admin` can issue refunds (`orders.orders.refund` is in
  its seeded defaults); `vendor_admin` gained a scoped admin workspace
  (orders/inventory read). `administrator` keeps user *management* but not
  `users.users.delete`/`users.users.activate` — those stay least-privilege
  and are grantable per user or to `security_admin`.

## 3. Data model

`custom_roles` table (migration `2026_10_19_000001_create_custom_roles_table`):

| column      | type             | notes                        |
|-------------|------------------|------------------------------|
| id          | uuid pk          |                              |
| slug        | varchar(40) uniq | `^[a-z][a-z0-9_]{2,39}$`     |
| name        | varchar(60)      | display name                 |
| description | varchar null     | optional                     |
| created_by  | uuid null        | actor                        |
| timestamps  |                  |                              |

Canonical roles stay code-defined (`Core\Enums\AppRole`, 40 roles); the
registry is the single access point for "which roles exist":

- `Core\Services\RoleRegistry` (`RoleRegistryInterface`, bound in
  `AppServiceProvider`): `canonical()`, `custom()`, `all()`, `exists()`,
  `isCore()`, `label()`, `holderCount()`, `create()`, `delete()`.
- `delete()` is refused while users still hold the role unless the caller
  supplies `reassign_to`; holders move to that role in the same transaction.
- Every validation site that used `Rule::in(AppRole::values())` / hardcoded
  role lists now resolves through the registry: grant/revoke/assign/update
  requests, `AdminUserController` role filter, `RoleAssignmentService`.

## 4. API surface (all `role:super_admin`)

| method | path                                | behavior |
|--------|-------------------------------------|----------|
| POST   | `/api/admin/rbac/bulk`              | one transaction: validates role + permission names against the catalog, upserts granted rows / writes denied rows, one audit entry, one cache flush |
| POST   | `/api/admin/rbac/roles`             | create custom role (name, slug, description, permissions[]); reserved/duplicate slugs rejected; explicit `slug` wins, otherwise derived from name (`slugifyRole`, leading digits/underscores stripped server-side too) |
| DELETE | `/api/admin/rbac/roles/{slug}`      | delete custom role; 422 while users hold it unless `reassign_to` moves them atomically; a built-in role is *retired* by a super admin (out of service, restorable via `POST /rbac/roles/{role}/restore`); unknown rejected with 404 |
| POST   | `/api/admin/rbac/roles/{role}/reset`| canonical roles only: delete the role's permission rows and reinsert `PermissionSeeder::defaultsFor($role)` (state granted) |

Least privilege: `BulkRolePermissionRequest::authorize()` requires the actor
to already hold **every permission they grant** (the route itself remains
super-admin-only, so this is defense in depth). Revokes are never escalated
up.

Existing endpoints kept: `GET /rbac/roles` and `GET /rbac/matrix` now return
`label` / `user_count` / `is_core` / `is_custom` metadata per role; grant /
revoke / user-permission routes unchanged.

## 5. Permission semantics (unchanged, mirrored everywhere)

- Comma-separated middleware params are OR; `&` inside a param is AND;
  `.*` suffix is a wildcard over the canonical catalog; an empty token is
  false. `WorkspaceResolver` mirrors this exactly
  (`satisfiesPermissionExpression/Requirement/Token`) so navigation hrefs
  agree with `EnsureUserHasPermission`.
- Denied rows persist (`role_permissions.state = denied`) so revocation is
  reversible: restore flips the row back to granted without losing its
  definition; the UI surfaces denied chips with a restore action.
- `PermissionSeeder` remains the single source of truth for canonical
  defaults: `defaultsFor($role)` / `isDefaultRole($role)` are shared by the
  seeder and the reset endpoint so they cannot drift. Catalog size is now
  ~214 entries (added `users.users.manage`, `brands.brands.view`,
  `brands.brands.manage`, `products.products.manage` for the console gates).

Cache: `rbac.matrix` (TTL 300s) and `permission.scopes`; every write path
(grant, revoke, bulk, create/delete role, reset) flushes once inside its
transaction boundary.

## 6. UI composition

Page: `resources/js/pages/admin/Rbac.tsx` (rewritten; scopes section kept).

- Stats strip — roles, custom roles, active grants, revoked count
  (`RbacStats`).
- Grant access bar — role picker + permission picker + grant, kept on the
  single-grant endpoint (`GrantAccessBar`).
- Role grid — `RoleCard` per role: Core/Custom badge, holder count,
  permission chips (first N + "+N more"), Manage; custom roles also expose
  Delete with a confirm dialog.
- Manage sheet (`ManageRoleSheet`) — full permission picker for a role with
  current granted/denied state; Save sends the computed diff through
  `/rbac/bulk` (`diffRoleSelection`), then refreshes.
- Create sheet (`CreateRoleSheet`) — name -> slug auto-derive, description,
  permission selection, create -> role appears in the grid.
- Filters — search + catalog grouping via `filterCatalog` / `groupCatalog`.
- Denied chips (`DeniedPermissionChip`) render struck-through with a restore
  action; chips use `PermissionChip`.

Shared helpers: `resources/js/lib/rbac.ts` (`humanizeRole`, `roleLabel`,
`slugifyRole`, `roleBadge`, `matrixStats`, `groupCatalog`, `filterCatalog`,
`diffRoleSelection`, `ROLE_SLUG_PATTERN`) — unit-tested in `rbac.test.ts`.

Components reuse existing primitives only: `Button`, `Sheet`, `Card`, `Ui`
(confirm dialog), `SearchInput`, `DataTable`, project tokens for color /
radius / type. No new design language was introduced.

## 7. Files

Created:

- `database/migrations/2026_10_19_000001_create_custom_roles_table.php`
- `Core/Services/RoleRegistry.php`, `Core/Services/Contracts/RoleRegistryInterface.php`
- `Modules/Admin/Http/Requests/BulkRolePermissionRequest.php`,
  `Modules/Admin/Http/Requests/CreateCustomRoleRequest.php`
- `resources/js/lib/rbac.ts` (+ `rbac.test.ts`)
- `resources/js/components/admin/rbac/{RbacStats,PermissionChip,RoleCard,PermissionPicker,GrantAccessBar,ManageRoleSheet,CreateRoleSheet}.tsx`
- `tests/Feature/Admin/{RbacBulkUpdateTest,RbacRoleResetTest,CustomRoleLifecycleTest}.php`
- `e2e/admin-rbac.spec.ts`

Modified (highlights):

- `Modules/Admin/Http/Controllers/AdminRbacController.php` (metadata,
  bulk/create/delete/reset, `CORE_ROLES`)
- `Modules/Admin/Routes/api.php` (4 new routes)
- `Core/Services/PermissionService.php` + interface (bulk, reset)
- `database/seeders/PermissionSeeder.php` (`defaultsFor`, `isDefaultRole`)
- `app/Providers/AppServiceProvider.php` (registry binding)
- `Core/Services/WorkspaceResolver.php` (permission-gated href parity)
- `Core/Services/RoleAssignmentService.php`, `AdminUserController`,
  request validators (registry-based role validation)
- `resources/js/pages/admin/Rbac.tsx`

## 8. Phase 1 enforcement rollout (2026-10-20)

- `routes/web.php` admin section: every page now carries a `permission:`
  gate (approvals `products.products.approve`, categories `categories.*`,
  users `users.users.manage`, products `products.products.manage`, brands
  `brands.brands.view`, CMS/newsletter `cms.pages.manage`, navigation
  `navigation.view`, wallet `payments.payments.view`, finance
  `finance.overview.view`, payouts `finance.payouts.manage`, support
  `support.tickets.view`, audit `audit.logs.view`, settings
  `settings.system.update`, domain consoles `*.overview.view`, returns
  `orders.orders.view`, reviews `reviews.reviews.moderate`, etc.).
- `Modules/Admin/Routes/api.php`: granular permissions on every admin API
  (users view/manage/suspend/activate, vendors, orders view/update/refund,
  finance transactions/payouts, support assign, departments, brands, domain
  routes: pharmacy, building, disputes, refunds, subscriptions, wallet,
  notifications, properties, reviews, returns).
- Module routes converted role→permission: Healthcare, Food, Jobs, Rides,
  Vendors (suspend), Pharmacy, KYC review.
- Tests updated to seed `PermissionSeeder` and assert permission truth
  (`AdminRoleAuthorizationSuiteTest`, `AdminAuthorizationMatrixTest`,
  `ConsoleNavPermissionTest`, `RbacLifecycleTest`, workspace tests, domain
  and journey tests). Module CRUD suites (Food/Jobs/Healthcare/Pharmacy/
  Hotels) now seed the matrix so role holders actually exercise their gates.

## 9. Phase 2 console gap audit (2026-10-20)

| Area | Finding | Action |
|------|---------|--------|
| Jobs | `/admin/jobs` already ships full post CRUD + applications triage (`admin/Jobs.tsx`) | none needed |
| Rides | `/admin/transport` already ships rides + flights queues and flight activation (`Modules/Rides` admin APIs) | none needed |
| Job Seekers | Consumer directory + work-request lifecycle existed; **no admin visibility** | **Built**: `/admin/job-seekers` (workers + work requests tabs), admin API (`GET/PUT/DELETE/POST restore /api/admin/job-seekers`, `GET /api/admin/work-requests`), nav entry, permission gates (`job_seekers.overview.view/manage`, `job_seekers.requests.manage`), soft-delete/restore with active-request guard, verification toggle reaching `verified_only` public search |
| Agriculture | No module: deep pages read Needs listings (`NeedController::agriculture`) | **Built**: `/admin/agriculture` console over the existing needs/profile/product data (`GET /api/admin/agriculture/{overview,products,farmers,workers}`, `POST .../{products,workers,farmers}/{id}/moderate`), permission-gated by `agriculture.*`, audited moderation; dedicated `AdminAgricultureConsoleTest` |
| Deals | No module: deals are Needs items (`/api/deals`, `NeedController::deals`) | **Built**: `/admin/deals` console (`GET /api/admin/deals[/overview]`, `POST .../{id}/moderate`, `POST .../{id}/visibility`); status transitions delegate to the Needs workflow, visibility maps to `is_available`; dedicated `AdminDealsConsoleTest` |
| Messaging | User chat has no admin console (support tickets do) | **Built**: `/admin/messaging` read-only inbox for support roles plus soft delete/restore for `support_admin` (`GET /api/admin/messaging/conversations[/{id}]`, `DELETE/POST restore`, `DELETE messages`); conversations/messages soft-deleted and audited; dedicated `AdminMessagingConsoleTest` |
| Delivery managers | Directory read was auth-only; writes used a role-list helper | **Hardened**: directory read now `delivery.deliveries.view`, delete/assign `delivery.deliveries.manage`, `transport_admin` gained the matching manage permission; self-service registration/availability/completion and the vendor stripped-profile view keep their controller-level fan-out (tested by 20 Delivery tests) |

The new Job Seekers surfaces follow the established pattern: server-rendered page +
JSON API with per-route `permission:` middleware, audit entries on every moderation
write, console nav entry, render/allow-sweep/parity/nav tests and a dedicated
feature suite (`AdminJobSeekerConsoleTest`, 5 tests).

The Agriculture, Deals, and Messaging consoles reuse the same pattern (dedicated
`Admin*ConsoleTest` suites, allow-sweep/parity/matrix probes). Newsletter gained
search/pagination, delete, and streamed CSV export behind
`newsletter.subscriptions.view/manage`; Notifications gained search, recipient
lookup, audience counts, targeted send (user/role/all), and soft delete behind
`notifications.overview.view/manage`. The sidebars and dashboard were verified
end-to-end with `e2e/admin-sidebar.spec.ts`: every `/admin` nav link navigates,
dashboard totals render once above the Admin Access panel, and access switches are
live (self-toggle disabled).

## 10. Out of scope / follow-ups

- Separate custom-role-only `role:` gates (none left for admin pages; only
  `/admin/rbac` + RBAC writes remain `role:super_admin`).
- Per-role audit history UI (audit entries already written).
- Role slug renames; importing/exporting role definitions.

## 11. Permission-authority sweep (2026-10-22)

Every admin route is now gated by the **permission** it actually needs; role
middleware was removed wherever it shadowed a working permission, so a custom
role holding a domain permission can use that domain''s console.

- Hotels, Reviews, Subscriptions, Real Estate create, Learn course/moderation
  routes: `role:` lists dropped in favour of `permission:` gates.
- Page gates aligned with their data APIs: `/admin/finance`
  (`finance.transactions.view`), `/admin/jobs` (`jobs.applications.view`),
  `/admin/job-seekers` (`job_seekers.requests.manage`), `/admin/transport`
  (`rides.overview.view`), `/admin/learning/courses` (`learn.courses.manage`).
- `/admin/rbac` + the per-user permission editor now use
  `permission:users.permissions.manage` (previously super-admin only, so
  `administrator` held a permission it could never use).
- Support lifecycle, needs moderation, building-service transitions, doctor
  availability and the inventory scope now honour their permission instead of
  a hard-coded role list.
- Module admin routes (`/api/admin/hotels`, `plans`, `reviews`, `services`,
  `transport`, `work-requests`) run through `auth:sanctum` + the
  account-active middleware, so bearer clients work and suspended accounts are
  blocked.
- A vendor now gets the vendor workspace by **ownership** of a `vendors` row
  (not by role), so a registered vendor lands in `/vendor`.

## 12. Customer-flow completeness (2026-10-22)

Fixed the flows that could not complete at all: ticket creation (the API wants
`message`, the form sent `description`), ride booking (required coordinates
were hidden), checkout (cart variants were dropped, so the wrong variant was
priced and stocked), privacy settings (read an admin-only endpoint and silently
showed "all on"), profile editing (wrote `profiles.*` but read `users.*`),
return requests (the order id never reached the form), prescription upload
(created no `prescriptions` row, so the Rx gate stayed closed), and product
reviews (written to `reviews`, read from `product_reviews`).
Lists that discarded `meta` (orders, tickets, wallet, payments,
notifications, experts) now paginate, and filters the API supports
(notifications, experts) are wired.

## 13. Mobile navigation (2026-10-22)

The marketplace header no longer shows the brand badge on small screens: the
slot carries the `Open menu` button, which opens a drawer with the signed-in
account''s **role-aware sidebar** (`AppSidebarNav`, driven by the
server-shared workspace list) plus the site navigation. The customer shell
(`AppLayout`) exposes the same sidebar in its drawer, and the admin console
keeps its own permission-filtered console nav. Covered by
`e2e/marketplace-header.spec.ts` (customer, super admin and vendor accounts).

## 14. Frontend contract audit

`scripts/audit-frontend-contracts.mjs` cross-checks every internal link, every
`api.*` call and every `inertia(...)` page against `php artisan route:list`:
0 broken links, 0 dead API calls, 0 missing pages.

## 15. Home experience pass (2026-10-22)

Re-audited the whole Home surface (page, sections, eight-tile category row,
search, admin builder, seed data) and closed the defects found:

- **Card imagery**: `ProductCard` and `SectionRail` render through the shared
  `Image` component (dead URLs fall back to `/placeholder.svg` instead of a
  broken-image icon), and a missing product image shows the neutral `Package`
  glyph — never the shopping-cart icon.
- **Category tiles honor the database**: the admin-entered Lucide icon
  (`categories.icon`) resolves first via `lib/verticals.ts::iconFromName`,
  then the slug catalogue.
- **Seed coverage**: `PlaceholderImageSeeder` also fills
  `service_definitions.image_url` and `aid_requests.images`; `PlaceholderArt`
  gained `wrench` and `heart` glyphs. Aid cards on Home read `images[0]`.
- **Building-services**: worker cards and profile render the seeded
  `avatar_url` through `Image` with the HardHat/User fallback.
- **Mobile drawer**: the modal moved out of `<header>` (the header's
  `backdrop-filter` was the containing block, so the backdrop only covered
  the 60 px header strip), anchored to the `left-0` edge to match
  `AppLayout`/`ConsoleLayout`, with the `drawer-in-left` slide animation and
  body scroll lock. `aria-haspopup` is `dialog`; Escape, backdrop, close
  button and navigation all close it.
- Home-section create/delete stays `role:super_admin` + `cms.home.manage` by
  explicit contract (`HomeSectionManagementTest`); list/update/reorder remain
  on the permission.

Verification: backend 58 tests (Home/seed/WaveD batches) green, vitest 118,
typecheck + eslint clean, build OK, e2e `marketplace-header` + `marketplace`
60/60, contract audit 0/0/0. Limitation at the time: no licensed product
photographs existed locally, so product cards showed the type-aware generated
art pipeline. **Resolved in §16** — 92 real photographs now live in
`database/seeders/assets/` and win over generated art.

## 16. Real demo photographs + test-artifact cleanup (2026-10-22)

Replaced the generated-art-only demo imagery with genuinely real,
freely-licensed photographs, removed the synthetic test junk that crowded
Home, and locked the admin product upload contract with tests.

### Photo pipeline

- `scripts/fetch-demo-photos.mjs` downloads Creative-Commons / public-domain
  JPEGs from the Wikimedia Commons API into `database/seeders/assets/<folder>/`,
  keyed by the Laravel `Str::slug()` of each row title (dots are stripped to
  match `Str::slug`, e.g. `Soundbar 2.1 Channel` → `soundbar-21-channel`).
  A custom User-Agent is required — Commons rejects the default PHP/cURL one.
- Candidate ranking: hard-rejects maps/charts/paintings/murals, penalises
  archive plates, engravings, museum scans and any 18xx/19xx/20xx title, and
  drops contextually-wrong subjects (a leather jacket for "Denim Jacket", a
  yoga shot for "Laravel Advanced") unless the hint asks for them. A curated
  `OVERRIDES` map pins the four rows whose search results never converged
  (slip-on shoes, pleated skirt, wool overcoat, digital marketing).
- Credits for all 92 files (file, source page, author, license) are written to
  `database/seeders/assets/credits.json` + `CREDITS.md`; re-running is
  idempotent and only fills gaps.
- `ProductImageSeeder` (products) and `PlaceholderImageSeeder` (hotels,
  restaurants, medicines, needs, services, banners, aid, courses) copy the
  asset into `storage/app/public/seed/...`, record real mime/dimensions in the
  media library with `meta.source = "photo"`, and drop the superseded
  generated PNG. A real photo always wins; custom/external URLs are never
  replaced. Verifications: 40/40 active demo products + 5 courses + the
  hotels/restaurants/medicines/services/aid/needs rows carry photo URLs; the
  Home payload ships 49 `/storage/seed/...` images (39 product JPEGs + the
  remaining generated art), every checked URL serves `image/jpeg` 200.

### Test-artifact cleanup

- `TestDataArtifactSeeder` (runs after `DemoCatalogRefreshSeeder` in
  `DatabaseSeeder`) hides every synthetic row left by e2e/faker runs:
  64 `E2E`/`Playwright` products (→ inactive), 128 junk courses (→ draft),
  74 junk aid requests, 70 junk need items, 184 junk need requests (→ soft
  delete), 1 junk service definition (→ draft). Idempotent with per-table
  visibility guards; genuine records — including the user-created
  `my first try` product and the `DEMO:`-prefixed demo titles — are untouched.
- Home now shows the real catalogue instead of six screens of test products.

### Admin product media lock-in

- The admin product modal already uploads device image/gallery/video through
  `MediaUploadInput` (client compress, ≤12 MB videos pass through untouched);
  this is now pinned by `AdminProductManagementTest::test_admin_create_persists_image_and_video_media_fields`
  (create + update with `image_url`/`video_url`/`production_video_url`) and
  `e2e/admin.spec.ts::super admin adds a product uploading image and video
  files from the device` (real file-input upload of a crafted MP4 + big JPEG,
  previews, API persistence, GET 200).

### Test fixes found by the re-seed

- `e2e/admin.spec.ts` fulfilment list gained `kojo.farmer@everythingneed.com`
  (Kojo Organic Farms owns the agriculture products; hiding the E2E junk made
  one of those the first buyable product).

Verification: seeder PHPUnit batch 13/13, `AdminProductManagementTest` 9/9,
e2e `admin` + `media-upload` + `vendor-products` 11/11, marketplace regression
58/60 then 6/6 on retry (two navigation timeouts under concurrent load, no
assertion failures), vitest 118, eslint clean, Home 200. Known limitation:
photo choice is sample-verified by eye (Wikimedia search cannot guarantee
subject fidelity); products with no asset keep the type-aware generated art
(`my first try` intentionally included).