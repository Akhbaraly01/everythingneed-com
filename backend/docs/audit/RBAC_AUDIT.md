# RBAC Audit — Role-Based Access Control

**Date:** 2026-11-10  
**Source:** `database/seeders/PermissionSeeder.php`, `routes/web.php`, `routes/api.php`, `Modules/Admin/Http/Controllers/AdminRbacController.php`

---

## 1. Architecture

EverythingNeed uses a backend-authoritative RBAC model:

- **Roles** are collections of permission tokens
- **Permission tokens** follow the pattern `{module}.{resource}.{action}`
- **Middleware** `permission:{token}` enforces access at the route level
- **Role assignments** are stored in `role_permissions` table
- **User roles** are stored on the user record

### Enforcement Flow

```
Request → Route → permission:{token} middleware → User has role → Role has permission → Allow/Deny
```

The middleware is backend-authoritative — no frontend permission checks exist for security decisions. The frontend uses role/permission data only for UI visibility (showing/hiding navigation items, buttons).

---

## 2. Role Inventory (27 Roles)

### L1 — Full Access

| Role | Description | Permissions |
|---|---|---|
| super_admin | Full system access | All 236 permissions |
| platform_ops | Platform operations | All except security-critical |

### L2 — Domain Administrators

| Role | Domain | Key Permissions |
|---|---|---|
| administrator | General admin | Broad module access |
| security_admin | Security | audit.logs.view, users.permissions.manage |
| analytics_admin | Analytics | analytics.overview.view |
| orders_admin | Orders | orders.orders.view, orders.* |
| wallet_admin | Wallet | wallet.* |
| support_admin | Support | support.* |
| real_estate_admin | Real Estate | real_estate.* |
| needs_admin | Needs | needs.overview.view, needs.* |
| vendor_admin | Vendors | vendors.vendors.view, vendors.* |
| finance_admin | Finance | finance.overview.view, finance.* |
| healthcare_admin | Healthcare | healthcare.overview.view, healthcare.* |
| learning_admin | Learning | learn.overview.view, learn.* |
| marketplace_admin | Marketplace | products.*, deals.* |
| building_admin | Building Services | building_services.* |
| agriculture_admin | Agriculture | agriculture.* |
| food_admin | Food | food.* |
| hotel_admin | Hotels | hotels.* |
| pharmacy_admin | Pharmacy | pharmacy.* |
| jobs_admin | Jobs | jobs.* |

### L3 — Review & Verification (Least Privilege)

| Role | Purpose | Key Permissions |
|---|---|---|
| needs_viewer | View needs only | needs.overview.view (read-only) |
| payout_reviewer | Review payouts | finance.payouts.manage |
| refund_agent | Process refunds | orders.refunds.process |
| inventory_manager | Manage inventory | inventory.stock.view |
| cms_editor | Edit CMS pages | cms.pages.manage |
| auditor | View audit logs | audit.logs.view |
| analyst | View analytics | analytics.overview.view |
| moderator | Moderate content | reviews.reviews.moderate |
| support_agent | Handle tickets | support.tickets.view |
| content_manager | Manage content | cms.*, content.* |
| customer_service | Customer support | support.tickets.view |
| category_admin | Category-specific admin | needs.overview.view + category-specific |
| vendor_manager | Manage vendors | vendors.vendors.view |
| content_admin | Content management | cms.pages.manage |
| kyc_reviewer | KYC review | kyc.applications.review |
| learning_reviewer | Review learning content | learn.posts.review |

---

## 3. Permission Token Inventory (236 Tokens)

### Token Pattern

```
{module}.{resource}.{action}
```

### Examples by Module

| Module | Tokens |
|---|---|
| Products | products.products.manage, products.products.approve |
| Categories | categories.categories.view |
| Support | support.overview.view, support.tickets.view |
| Audit | audit.logs.view |
| Users | users.permissions.manage, users.users.manage |
| Settings | settings.system.update |
| Analytics | analytics.overview.view |
| Reports | reports.reports.view |
| Vendors | vendors.vendors.view |
| Inventory | inventory.stock.view |
| Orders | orders.orders.view |
| CMS | cms.pages.manage, cms.home.view |
| Navigation | navigation.view |
| Media | media.view |
| Modules | modules.view |
| Forms | forms.view |
| Services | services.overview.view |
| Brands | brands.brands.view |
| KYC | kyc.applications.view, kyc.applications.review |
| Hotels | hotels.overview.view |
| Food | food.overview.view |
| Agriculture | agriculture.overview.view |
| Deals | deals.deals.view |
| Messaging | messaging.overview.view |
| Transport | transport.overview.view, rides.overview.view |
| Vehicles | vehicles.admin.view, vehicles.admin.approve |
| Building Services | building_services.overview.view, building_services.workers.manage |
| Jobs | jobs.overview.view, jobs.applications.view |
| Job Seekers | job_seekers.overview.view, job_seekers.requests.manage |
| Finance | finance.payouts.manage, finance.overview.view, finance.transactions.view |
| Healthcare | healthcare.overview.view, healthcare.aid.view |
| Learn | learn.overview.view, learn.courses.manage, learn.posts.review |
| Pharmacy | pharmacy.overview.view |
| Real Estate | real_estate.overview.view |
| Needs | needs.overview.view |
| Reviews | reviews.reviews.moderate |
| Subscriptions | subscriptions.subscriptions.view |
| Notifications | notifications.overview.view |
| Payments | payments.payments.view |
| Delivery | delivery.deliveries.view |

---

## 4. Route-Level Enforcement

### Web Routes (`routes/web.php`)

**52 middleware applications** across admin route groups:

```php
Route::middleware('permission:products.products.approve')->prefix('admin')->group(...);
Route::middleware('permission:users.permissions.manage')->prefix('admin')->group(...);
Route::middleware('permission:finance.payouts.manage')->prefix('admin')->group(...);
// ... 49 more
```

### API Routes (`routes/api.php`)

**6 middleware applications**:

```php
->middleware('permission:newsletter.subscriptions.view');
->middleware('permission:newsletter.subscriptions.manage');
->middleware('permission:kyc.applications.review');
```

### Multi-Permission Routes

Some routes accept multiple permissions (OR logic):

```php
Route::middleware('permission:transport.overview.view,rides.overview.view')->prefix('admin')->group(...);
Route::middleware('permission:vehicles.admin.view,vehicles.admin.approve')->prefix('admin')->group(...);
Route::middleware('permission:building_services.overview.view,building_services.workers.manage')->prefix('admin')->group(...);
```

---

## 5. RBAC Management UI

### Admin RBAC Console

- **Route:** `/admin/rbac`
- **Controller:** `AdminRbacController`
- **Frontend:** `resources/js/pages/admin/Rbac.tsx`
- **Permission required:** `users.permissions.manage`

### Features

- View all roles and their permission assignments
- Create/edit custom roles
- Assign/revoke permissions from roles
- View user role assignments
- All changes are audited via the audit log

---

## 6. Test Coverage

| Test File | Coverage |
|---|---|
| `tests/Feature/Admin/NeedsViewerRbacTest.php` | Verifies needs_viewer can view but not edit |
| `tests/Feature/Admin/AdminNeedsConsoleTest.php` | Admin console access by role |
| `tests/Feature/Admin/AdminDashboardNeedsAttentionTest.php` | Dashboard visibility per role |

---

## 7. Gap Analysis

| Finding | Severity | Recommendation |
|---|---|---|
| API routes have only 6 permission gates vs 52 on web | Medium | Add permission middleware to API routes that perform privileged operations |
| No programmatic test for all 236 permission tokens | Low | Consider generating automated permission matrix tests |
| Frontend navigation filtering relies on role names, not permission checks | Low | Consider passing permission tokens to frontend for finer-grained UI control |

---

## 8. Conclusion

The RBAC system is well-structured with:
- 27 well-defined roles across three privilege tiers
- 236 granular permission tokens following a consistent naming pattern
- Strong route-level enforcement on web routes (52 gates)
- Backend-authoritative design — frontend never makes security decisions
- Dedicated admin UI for role and permission management
- Test coverage for key role/access scenarios

The primary improvement area is extending RBAC enforcement to API routes, which currently have lighter coverage.
