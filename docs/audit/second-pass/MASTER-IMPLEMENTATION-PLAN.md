# Master Implementation Plan — Second Pass

Status: implementation and verification phase complete; awaiting browser review and explicit push approval.

## Sequence followed
1. Phase Zero baseline (docs/audit/second-pass/BASELINE.md).
2. NEEDS: privacy-by-default review queue, admin publication, sanitized public payloads, privacy-correct test contracts.
3. Healthcare: five modes, center search, doctor/center management, availability consistency, aid safety, prescription verification gate.
4. Home: single canonical feed route, deterministic pagination, timeout/retryable load-more, real seeded content.
5. Media/seed reproducibility: storage link guard, asset manifest copied into database/seeders/assets, dead-host healing, deploy docs.
6. Remaining modules: money integrity (merchant/wallet), CMS public visibility, jobs duplicate/validation, inventory guards, cart tier pricing, geo search endpoints.
7. Regression: partitioned full PHP suite, Vitest, TypeScript, ESLint, production build, Playwright browser checks.
8. Local release preparation only. No push.

## Deferred / partial
- Healthcare Aid has no disbursement/payout workflow; funds are tracked as raised_amount only.
- Account privacy page stores preference keys but no public-profile/online-status surface consumes them.
- Learn quiz enrollment gate remains unchanged because an existing test pins unenrolled attempt behavior.
- Admin-created home sections with unsupported slugs are still silently dropped by the storefront.
- Emergency intake warning and structured allergy/medicine columns remain future work.
