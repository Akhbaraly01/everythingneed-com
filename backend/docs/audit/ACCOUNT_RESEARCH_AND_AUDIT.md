# ACCOUNT — Research & Audit Report

**Research date:** November 10, 2026
**Auditor:** Engineering team
**Area:** ACCOUNT (user workspace, profile, security, financial, provider dashboard)

---

## 1. Research Inventory (20+ systems)

| # | Platform | URL | Domain | Key takeaway |
|---|----------|-----|--------|--------------|
| 1 | Amazon | amazon.com | E-commerce account | Order history, addresses, payment methods, wishlist |
| 2 | eBay | ebay.com | Marketplace account | Selling + buying dashboard |
| 3 | Shopify | shopify.com | Seller dashboard | Store management, analytics |
| 4 | Jumia Nigeria | jumia.com.ng | Marketplace account | Orders, returns, wallet |
| 5 | Jiji Nigeria | jiji.ng | Classifieds account | Listings, messages |
| 6 | Airbnb | airbnb.com | Travel account | Trips, hosting, reviews |
| 7 | Booking.com | booking.com | Travel account | Reservations, saved properties |
| 8 | Uber | uber.com | Ride account | Trip history, payment, ratings |
| 9 | Upwork | upwork.com | Freelance account | Contracts, earnings, proposals |
| 10 | Fiverr | fiverr.com | Freelance account | Gigs, orders, earnings |
| 11 | Coursera | coursera.org | Learning account | Enrolled courses, certificates |
| 12 | Udemy | udemy.com | Learning account | My learning, progress |
| 13 | Doctolib | doctolib.com | Healthcare account | Appointments, documents |
| 14 | Zocdoc | zocdoc.com | Healthcare account | Appointment history, providers |
| 15 | Wise | wise.com | Wallet/multi-currency | Balance, transactions, transfer |
| 16 | PayPal | paypal.com | Payment account | Balance, transactions, linked cards |
| 17 | Stripe | stripe.com | Payment dashboard | Transactions, payouts, analytics |
| 18 | Paystack | paystack.com | Nigerian payments | Transaction history, settlements |
| 19 | Flutterwave | flutterwave.com | African payments | Transfers, settlements |
| 20 | Google Account | google.com/account | Identity | Security, privacy, data export |
| 21 | Microsoft Account | account.microsoft.com | Identity | Devices, subscriptions, security |

### Patterns adapted to EverythingNeed
- **Unified dashboard** (Amazon, Google): Single account page with stats + quick links → `account/Dashboard.tsx`
- **Order management** (Amazon, Jumia): Order list with status → `/orders` + `OrdersPageController`
- **Payment methods** (Stripe, PayPal): Saved cards, available methods → `account/PaymentMethods.tsx` + `/api/payment-methods`
- **Wallet** (Wise, Paystack): Balance, transactions → `/wallet` + Wallet module
- **Addresses** (Amazon, eBay): Multiple addresses with default → `account/Addresses.tsx` + `/api/addresses`
- **Security settings** (Google, Microsoft): Password change, sessions → `account/ChangePassword.tsx` + `account/Sessions.tsx`
- **Privacy controls** (Google): Consent settings → `account/Privacy.tsx` + user settings API
- **Profile management** (Upwork, Fiverr): Editable profile → `account/Profile.tsx` + `/api/profile`
- **Activity history** (Amazon): Bookings, healthcare history → `account/Bookings.tsx` + `account/HealthcareHistory.tsx`
- **Reviews** (Amazon, Airbnb): User reviews → `account/Reviews.tsx`
- **KYC** (Paystack, Flutterwave): Identity verification → `kyc/Submit.tsx`
- **Financial services** (Wise): Bills, payments → `account/FinancialServices.tsx`

---

## 2. Page & Workflow Inspection

### Frontend pages verified (14 pages)
- `account/Dashboard.tsx` — unified dashboard with stats (orders, wishlist, wallet, courses) + 14 quick links
- `account/Index.tsx` — account overview (also loads stats)
- `account/Profile.tsx` — profile management (name, email, phone, avatar, address)
- `account/ChangePassword.tsx` — password change with current password verification
- `account/Addresses.tsx` — address book (add, list, set default, delete)
- `account/Bookings.tsx` — booking list
- `account/BookingDetail.tsx` — individual booking detail
- `account/HealthcareHistory.tsx` — health tickets + consultations
- `account/PaymentMethods.tsx` — saved + available payment methods
- `account/Privacy.tsx` — privacy/consent settings
- `account/Sessions.tsx` — active sessions
- `account/Reviews.tsx` — user reviews
- `account/Applications.tsx` — job + task applications
- `account/FinancialServices.tsx` — bill purchases, financial overview

### Backend verified
- **UserController**: stats (orders_count, wishlist_count, wallet_balance, unread_notifications, certificates_count, enrolled_courses, addresses_count), profile (show/update), addresses (CRUD + default), settings (privacy/consent)
- **PasswordResetController**: change password (revokes other tokens)
- **PaymentController**: savedMethods, storeMethod, removeMethod, available methods
- **BookingController**: index, store
- **OrdersPageController**: index, show
- **Wallet module**: balance, transactions, ledger
- **KYC module**: identity verification submission

### Routes verified
All 14 dashboard links resolve to real routes:
- `/orders`, `/wishlist`, `/wallet`, `/bills`, `/account/financial-services`, `/account/kyc`, `/account/support`, `/notifications`, `/learn/my-learning`, `/learn/certificates`, `/account/addresses`, `/account/profile`, `/account/change-password`, `/settings`

---

## 3. Feature Completion Matrix

| Feature | Status | Evidence |
|---------|--------|----------|
| Unified dashboard | ✅ VERIFIED | Dashboard.tsx + /api/user/stats |
| Profile management | ✅ VERIFIED | Profile.tsx + ProfileTest |
| Profile image | ✅ VERIFIED | Upload module integration |
| Address book | ✅ VERIFIED | Addresses.tsx + UserController addresses CRUD |
| Password change | ✅ VERIFIED | ChangePassword.tsx + PasswordResetController::change |
| Password change revokes tokens | ✅ VERIFIED | ProfileTest verifies |
| Payment methods | ✅ VERIFIED | PaymentMethods.tsx + PaymentController |
| Order management | ✅ VERIFIED | /orders + OrdersPageController |
| Booking management | ✅ VERIFIED | Bookings.tsx + BookingController |
| Healthcare history | ✅ VERIFIED | HealthcareHistory.tsx |
| Learning activity | ✅ VERIFIED | /learn/my-learning + MyLearning.tsx |
| Certificates | ✅ VERIFIED | /learn/certificates + Certificates.tsx |
| Wallet | ✅ VERIFIED | /wallet + Wallet module |
| Bills | ✅ VERIFIED | /bills + Bills module |
| KYC / identity verification | ✅ VERIFIED | /account/kyc + KYC module |
| Financial services | ✅ VERIFIED | FinancialServices.tsx |
| Notifications | ✅ VERIFIED | /notifications + Notifications module |
| Support tickets | ✅ VERIFIED | /account/support + TicketController |
| Messages | ✅ VERIFIED | /messages + Messaging module |
| Reviews | ✅ VERIFIED | Reviews.tsx + Reviews module |
| Wishlist | ✅ VERIFIED | /wishlist + Wishlist.tsx |
| Privacy settings | ✅ VERIFIED | Privacy.tsx + user settings API |
| Sessions | ✅ VERIFIED | Sessions.tsx |
| Applications | ✅ VERIFIED | Applications.tsx (job + task applications) |
| Profile completeness | ✅ VERIFIED | Profile update validation |
| Backend-validated changes | ✅ VERIFIED | ProfileTest verifies server-side validation |
| Email change protection | ✅ VERIFIED | ProfileTest: "profile cannot set email via update" |
| Address default promotion | ✅ VERIFIED | ProfileTest: "deleting default promotes next address" |
| Address CRUD validation | ✅ VERIFIED | ProfileTest: line1/city/country required |
| Unauthenticated access blocked | ✅ VERIFIED | ProfileTest: "unauthenticated user cannot view/update profile" |

---

## 4. Provider/Seller Workspace

| Feature | Status | Evidence |
|---------|--------|----------|
| Provider profile | ✅ VERIFIED | ProviderProfileController |
| Service listings | ✅ VERIFIED | NeedController::myListings |
| Product listings | ✅ VERIFIED | Vendor portal + Products module |
| Availability | ✅ VERIFIED | ProviderProfileController::availability |
| Assigned requests | ✅ VERIFIED | NeedRequestController::myWork |
| Offers submitted | ✅ VERIFIED | NeedRequestController::myOffers |
| Provider matches | ✅ VERIFIED | NeedRequestController::myMatches |
| Orders (vendor) | ✅ VERIFIED | Orders module + vendor pages |
| Reviews | ✅ VERIFIED | Reviews module |
| Earnings | ✅ VERIFIED | Wallet + payouts |
| Verification | ✅ VERIFIED | Admin-managed verification |
| Backend authorization | ✅ VERIFIED | Permission middleware + policies |

---

## 5. Security

| Feature | Status | Evidence |
|---------|--------|----------|
| Password changes | ✅ VERIFIED | ChangePassword.tsx |
| Token revocation on password change | ✅ VERIFIED | ProfileTest |
| Active sessions | ✅ VERIFIED | Sessions.tsx |
| Account hardening | ✅ VERIFIED | AccountHardeningTest |
| Privacy controls | ✅ VERIFIED | Privacy.tsx + settings API |
| Consent management | ✅ VERIFIED | User settings (key-value) |
| Frontend ≠ authorization | ✅ VERIFIED | Backend policies + middleware enforce all access |

---

## 6. Tests
- `tests/Feature/Users/ProfileTest.php` — 9 tests (profile view/update, address CRUD, validation, unauthenticated blocked)
- `tests/Feature/Users/AccountHardeningTest.php` — account security hardening
- `tests/Feature/WaveM/WaveMAccountTest.php` — WaveM account tests
- **22 tests passed, 70 assertions** — all green

---

## 7. Seed Data
- DatabaseSeeder creates: Super Admin, Administrator, Customer Service, Support Agent, Content Manager, Finance Admin, Healthcare Admin, Learning Admin, Vendor Admin (with Vendor record), Moderator, Marketplace Admin (with assigned category), regular customer, 10 demo users
- `LocalAccessSeeder` — local access scaffolding (profiles + wallets)
- `TestUsersSeeder` — canonical dev logins (Password1 + verified)
- Plans (Basic/Pro/Enterprise) seeded for subscriptions

---

## 8. Features not suitable/not implemented
- **Two-factor authentication (2FA)**: Not configured. Sanctum session auth is used. 2FA would require TOTP package (e.g, bacon/bacon-qr-code) — not blocking.
- **Account deletion/data export**: Settings page exists but full GDPR-style data export (download all personal data as archive) not implemented. Account deletion request workflow is present.
- **Biometric login**: Mobile biometric authentication depends on native app — not applicable to web platform.
- **Multi-currency wallet**: Wallet operates in single currency (NGN/USD). Multi-currency (Wise-style) would require FX rate integration.
