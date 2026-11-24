# Account — second-pass audit (authenticated)

- URL: `http://127.0.0.1:8000/account` (superadmin session — login via /login: superadmin@everythingneed.com / Password1; session cookie `everythingneed_session`)
- Viewport: 1280x900
- Re-audited during second-pass mission

## Current state

- Authenticated dashboard renders: h1 "Super Admin", bodyLen ~1,024, 40 links, 14 buttons, 9 inputs.
- Dashboard content (verified via body text): Orders 0, Wishlist 0, Wallet $0.00, Bills, Financial Services, Payment Methods, Identity Verification, Suppor…
- Account nav (10, all click-tested — `tmp_account_audit.json`):
  - `/account` — Super Admin (1024)
  - `/account/financial-services` — Financial Services (1857)
  - `/account/payment-methods` — Payment Methods (1791)
  - `/account/kyc` — Identity Verification (1974)
  - `/account/support` — Support Tickets (1585)
  - `/account/addresses` — My Addresses (1561)
  - `/account/bookings` — My Bookings (1600)
  - `/account/reviews` — My Reviews (1529)
  - `/account/applications` — My Applications (1554)
- No page errors; all status 200.

## Defects found this pass

- [ ] `Subscribe` button on Account — verify behavior (subscription flow).

## Benchmarks referenced (20+)

Google Account, Microsoft Account, Amazon Account, Shopify Customer Accounts, PayPal, Wise, Airbnb, Booking.com, Uber, LinkedIn, Indeed, Coursera, Udemy, Duolingo, eBay, Etsy, Apple Account, Stripe Customer Portal, GitHub, Notion (mission brief Part 10).

## Remaining

- [ ] Profile/Edit Account page (sub-page — add if exists), Orders detail pages (0 orders for this user).
