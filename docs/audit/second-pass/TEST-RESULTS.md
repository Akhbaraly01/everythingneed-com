# Test Results — Second Pass

## Frontend
- `npm run typecheck` → exit 0.
- `npm run lint` → exit 0, 0 errors / 34 warnings.
- `npm run test:unit` → 22 files / 125 tests passed.
- `npm run build` → exit 0 (chunk-size warning only).

## PHP (partitioned; full single run exceeds tool deadline)
- Baseline partition: 315 suites completed with no failures before deadline.
- Remaining directories (`WaveH`–`WaveU`, `Web`, `Workspace`, `Unit/Seed`): 225 passed, 2 deprecated, 0 failed.
- Focused suites:
  - Needs + AdminNeeds + NeedsViewer: 55 passed.
  - WaveF: 16 passed / 298 assertions.
  - Healthcare + Pharmacy: 183 passed after fixes.
  - Merchant + Payments: 27 passed / 108 assertions.
  - WaveC + Merchant Cart + WaveI + Jobs + Inventory: 88 passed / 507 assertions.
  - HomeFeed + HomeSection: 14 passed / 119 assertions.
  - GeoSearch: 1 passed / 8 assertions.
  - AdminDetailRoutes + AdminRoleAuthorization: 53 passed / 1782 assertions.
  - ProductOrder after config-cache fix: 7 passed.
  - WaveK/WaveR/WaveU: 18 passed / 124 assertions.

## Browser (Playwright)
- `/` 200; See More appended 118→130 images and disappeared at end.
- `/api/home/feed?page=1&per_page=12` total 60; visible images not broken.
- `/admin/dashboard` and `/admin/needs` render real data with superadmin login.
- `/healthcare/consultations`: center selection lists 2 doctors; center `q` search works.
- Geo endpoints return Ghana states and Kumasi/Ashanti search results.
