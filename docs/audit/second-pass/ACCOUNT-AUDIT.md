# Account / Auth Audit — Second Pass

- Auth flows, session/token handling, 2FA, password reset and address ownership covered by existing suites; no new defect found.
- User settings endpoint is owner-scoped and used by `resources/js/pages/account/Privacy.tsx`.
- Known gap: four `privacy.*` preference keys are persisted but not consumed by any public profile/online-status surface; no public profiles exist.
- KYC can be submitted without document images; changing this requires product decision and existing test rewrites.

Status: PARTIAL.
