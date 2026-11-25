# Module Ownership and RBAC — Second Pass

| Module | Administrative owner | Representative permissions | Notes |
|---|---|---|---|
| NEEDS | needs_admin, platform_ops, administrator, super_admin | needs.requests.view/moderate/publish, needs.offers.manage | Customer cannot choose visibility; moderator publishes. |
| HEALTHCARE | healthcare_admin, super_admin, administrator | healthcare.doctors.manage, healthcare.schedules.manage, pharmacy.prescriptions.manage | Pharmacy verification endpoint gated by pharmacy.prescriptions.manage. |
| HOME/CMS | content_admin, cms_editor, administrator, super_admin | cms.pages.manage, home.sections.manage | Quick links/banners/home sections admin-owned. |
| ACCOUNT | security_admin, administrator, super_admin | users.manage, roles.manage | Owner-scoped user settings; no public profile surface. |
| LEARN | learning_admin, learning_reviewer | learn.courses.manage, learn.enrollments.view | Instructor workspace exists. |
| JOBS | jobs_admin | jobs.listings.manage, jobs.applications.review | Verified employer required. |
| MERCHANT | marketplace_admin, vendor_admin | merchant.suppliers.manage, merchant.orders.manage | Verified supplier/buyer workflows. |
| COMMERCE/ORDERS | orders_admin, refund_agent, finance_admin | orders.orders.view, refunds.refunds.manage | Scoped order detail tested. |
| WALLET/FINANCE | wallet_admin, finance_admin, payout_reviewer | wallet.transactions.view, payments.payments.view | Ledger idempotency and locking tested. |
| AUDIT | auditor, analyst, security_admin | audit.logs.view, audit.logs.export | No unrestricted private data exposure. |

All list/detail writes are server-side gated; browser verification covered super_admin admin dashboard and Needs console.
