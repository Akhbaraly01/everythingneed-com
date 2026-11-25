# Admin / CMS Audit — Second Pass

- Admin dashboard, Needs console and role matrix browser/API verified.
- CMS course_grid and learningCategories now use `Course::published()`; vendor_grid defaults to verified vendors; people grids filter active where column exists.
- Homepage admin section slugs are accepted but unsupported slugs still not rendered by the storefront.
- Super-admin access toggle, audit console, reports export and RBAC suites pass.

Status: PARTIAL.
