# Security Audit — Second Pass

## Fixed
- Needs: private-by-default review queue; no owner publication; sanitized public payload; DB default `review`.
- Pharmacy: bare upload cannot unlock Rx/Controlled; verified item-covering prescription required.
- Aid: public payload whitelist; locked donation totals; cross-user idempotency 4xx; throttle.
- Merchant/Payments: fake paid reference blocked; empty-wallet fallback fails closed; stock consumption transactional.
- CMS: draft courses and unverified vendors no longer leak into public grids.
- Jobs/inventory: duplicate application and negative stock guards.

## Tests
- Baseline failing admin/needs/rate-limit suites now green.
- Secret-pattern scan: 0 hits for private keys, DB_PASSWORD, APP_KEY=base64, live API keys in staged evidence/docs.
- No production secrets committed; config cache ignored.

## Remaining
- Exhaustive OWASP review not performed in this pass.
- Account privacy toggles, KYC document requirement, Learn quiz enrollment remain product decisions.
