# Master Requirements Register

Source of truth: the user completion directive (2026-10-23), the existing
product catalogs, and the shipped domain documentation. Requirement IDs are
stable; add rows rather than renumbering.

Status here tracks **acceptance evidence**, not route existence.

## Cross-cutting

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| ENG-001 | Persistent engineering memory | Requirements, backlog, journal, test evidence, security register, feature catalog exist and are updated each cycle | VERIFIED (2026-10-23) |
| ENG-002 | No duplicate application or frontend | One Laravel/Inertia app under `backend/`; no new SPA/admin app | VERIFIED (repository audit) |
| ENG-003 | Isolated test database | Needs tests run against `everythingneed_test_needs`; shared test DB not reset | VERIFIED |
| ENG-004 | Resumable checkpoints | Every session records exact unfinished tasks and next action | VERIFIED |
| A11Y-001 | Mobile navigation drawer | Left slide-in, backdrop, close, Escape, focus trap, focus return, scroll lock, correct nav, no overflow | VERIFIED (header e2e 8/8) |
| SEC-001 | Server-side authorization | Every sensitive operation re-checks ownership/role on the server | PARTIALLY VERIFIED (existing suites + ongoing audit) |
| SEC-002 | Secrets and private media | No secrets in source/reports; private files only via signed URLs | VERIFIED (Needs/KYC/workroom suites) |
| DATA-001 | Financial/booking integrity | Transactions, row locks, idempotency, immutable ledger where money moves | VERIFIED (existing suites) |
| DOC-001 | Honest status reporting | Claims map to cited commands/runtime evidence; limitations disclosed | VERIFIED |
| TEST-001 | Customer journeys are browser-verified | Every customer-facing journey has an e2e probe that drives the real UI and asserts the server-side result, on chromium/mobile/tablet | VERIFIED (cycle 011 added job apply, hotel reserve/cancel, identity verification, ride booking and property inquiry — 15/15; cycle 012 added the marketplace cart→checkout→paid→tracked journey, the flight booking and the whole food ordering journey — 9/9; cycle 013 added wallet top-up, learning enrollment→lesson→certificate and needs offer award via UI — 9/9; **every journey in the register is now browser-verified**) |

## Home

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| HOME-001 | Home sections use real authorized data with working destinations | Every section has a source, valid destination, and empty fallback | VERIFIED (WaveD 8/8; marketplace e2e 13/13) |
| HOME-002 | Real product/service/course/health imagery | Items display relevant media; no shared unrelated placeholder; no fabricated metrics | VERIFIED (active catalogue images exist; seeder 6/6) |
| HOME-003 | Admin-managed home sections | Authorized CRUD, ordering, visibility, destinations, limits, audit | VERIFIED (9/9; admin e2e toggle) |
| HOME-004 | Mobile drawer accessibility | Focus trap, initial focus, focus return, Escape, scroll lock | VERIFIED (header e2e 8/8) |

## Needs

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| NEEDS-001 | Full request → offer → accept → pay → fulfil lifecycle | Owner/provider/admin boundaries, race safety, audit, notifications | VERIFIED (163-test Needs suite) |
| NEEDS-002 | Provider directory and invite-only flow | Approved providers listed; paused resolvable; suspended hidden; saves scoped | VERIFIED |
| NEEDS-003 | Private request attachments | Owner-scoped paths, signed reads, forged/tampered refs refused | VERIFIED |
| NEEDS-004 | Edit, duplicate, visibility, saved items | Edit can clear fields/files; duplicate leaves history behind; invite trim enforced | VERIFIED |
| NEEDS-005 | Shortlisting and matching | Pending-only toggle; deterministic ranked matches; rating/paused signals | VERIFIED |
| NEEDS-006 | Human-needs breadth | Building, agriculture, household, professional, jobs, transport, food, property each have real workflows | VERIFIED (breadth audit closed dead ends across building, agriculture, transport, deals, jobs, food — properties/tasks swept clean 2026-10-25) |

## Learn

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| LEARN-001 | Course discovery, enrollment, lessons, progress, quizzes, certificates | Learner can enroll, consume content, pass/fail, and see progress | VERIFIED (cycle 013 re-run: `e2e/account-journeys.spec.ts` 9/9 × 3 projects asserts enrollment stored, progress reaching 100% and certificate issuance; PHPUnit Learn 94/746) |
| LEARN-002 | Honest multi-provider playback | Supported embeds/native media play in-app; unsupported providers show explanation + official link; no DRM bypass | VERIFIED (prior playback evidence) |
| LEARN-003 | Non-video lesson types | Text, image, mixed, audio/download resources render without requiring video | VERIFIED (cycle 006: body required on store/update; text+image+audio and resources-only lessons verified end-to-end, e2e 3/3 + feature 7/7) |
| LEARN-004 | Moderation and admin content controls | Review queue, publication, lesson management, permissions, audit | VERIFIED |

## Healthcare

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| HEALTH-001 | Physical consultation at a center | Center/professional/slot selection, conflict prevention, reference, manage | VERIFIED (UI chain via Book.tsx + Healthcare 125/501, 2026-10-25) |
| HEALTH-002 | Virtual consultation at a center | Center service, eligible expert assignment, check-in, secure room | VERIFIED (virtual slot → video-room join_url; expert eligibility gated by virtual_fee + published slots) |
| HEALTH-003 | Self-service virtual consultation at home | Professional availability, booking, secure join, history | VERIFIED (self-service page uses published calendar; chosen slot persists; confirmation renders date/time) |
| HEALTH-004 | Home healthcare services | Care type, service area, qualified provider, acceptance, status, completion | PARTIALLY VERIFIED (booking chain green; **service-area validation absent** — HEALTH-001B deferred) |
| HEALTH-005 | Clinical privacy and authorization | Patient/provider/center scoping, appointment-gated rooms, secure media, audit | VERIFIED (existing hardening suites; continue audit) |
| HEALTH-006 | Scheduling integrity | No double booking under concurrency; timezone-aware; leave/blocked periods respected | VERIFIED (availability engine 15/60; Healthcare 118/477) |

## Vertical services

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| JOBS-001 | A job seeker can apply and track the application | Apply from the posting page, confirmation, listed on "My applications", server row owned by the applicant (no duplicate/own-post) | VERIFIED (cycle 011 e2e 3/3; `JobApplicationJourneyTest` green) |
| HOTELS-001 | A guest can reserve a room and cancel the reservation | Room/date/guest selection, pending reservation with reference, cancellation confirmed, server status changes to cancelled | VERIFIED (cycle 011 e2e 3/3; Hotels suite 112-test domain batch green) |
| IDENT-001 | Identity verification is honest about the applicant's data | Only the masked document number is exposed (UI + API), submission confirmation visible, resubmission under review refused | VERIFIED (cycle 011 e2e 3/3; `WaveIWalletKycTest` green) |
| RIDES-001 | A rider can price a ride and book it without losing their choices | Fare band before booking, the chosen vehicle stays bound to the request, only that driver may accept, tracking page shows the vehicle | VERIFIED (cycle 011 e2e 3/3; `RideVehicleSelectionTest` 5/5) |
| ESTATE-001 | A renter can request a viewing of a property | Inquiry posts a real viewing request with a valid (not past) viewing date, the request is visible to the requester | VERIFIED (cycle 011 e2e 3/3; `ViewingTourSlotsTest` green) |
| FLIGHT-001 | A traveller can book a flight on a day the flight operates | Operating days are enforced server-side (a non-operating day is refused with no seat sold), the booking form blocks that date, the confirmation states the fare honestly (no payment is claimed) | VERIFIED (cycle 012 e2e 3/3; `FlightBookingTest` incl. the refusal case) |
| FOOD-001 | A customer can order food and follow the order | Restaurant → menu → cart (per-item notes) → checkout → tracker (order number, items, address, phone, notes, status) → history → cancel; the order persists the contact details | VERIFIED (cycle 012 e2e 3/3; `FoodOrderJourneyTest` 7/7) |
| CART-001 | A shopper can move from cart to a paid order without a false confirmation | The drawer and cart page load without an error, the summary shows the tax the server charges, the success screen appears only when the server confirms `succeeded`, and a failed payment can be retried without a second charge | VERIFIED (cycle 012 e2e 3/3; `PaymentRetryAfterFailureTest` 4/4) |
| TRN-001 | A customer can book any transport lane and the server owns the price | Passenger transport, moving services, delivery logistics, vehicle/equipment hire and freight services are each bookable; the price is computed on the server and a client-sent price is ignored; a retried submission returns the same booking instead of creating a second one | VERIFIED (cycle 023: `TransportBookingFlowTest` 29/29; e2e transportation journey 6/6 across chromium/mobile/tablet) |
| TRN-002 | Providers quote, the customer chooses, and the work is traceable | Several providers may quote one booking; the customer accepts exactly one; the accepted quote is the price charged; the assigned provider starts and completes; every step is written to a server-owned event trail; a provider who quoted can follow the outcome | VERIFIED (cycle 023: `TransportBookingFlowTest` 29/29 incl. the five-step event trail; e2e asserts `requested → quoted → quote_accepted → started → completed`) |
| TRN-003 | Only a verified provider may work, and the fleet is administrable | An unverified driver cannot see the open feed, quote or serve; an administrator approves or suspends drivers and vehicles; vehicles are retired rather than deleted so old bookings still resolve; the console counters are live counts | VERIFIED (cycle 023: `TransportModerationTest` 9/9) |
| TRN-004 | The transport lanes are browsable with real content | The transportation hub lists the five lanes with their real listing, request and live-booking counts; each lane has published listings, open requests and images | VERIFIED (cycle 023: `TransportationTaxonomyBridgeSeeder` + `TransportationCatalogueSeeder`; seeded 21 listings / 10 requests / 8 approved drivers / 8 vehicles; e2e hub probe 3/3) |

## Administration and RBAC

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| ADMIN-001 | Domain CRUD exists where the lifecycle needs it | Categories, products, services, providers, courses, centers, schedules, home, promotions, bookings, orders, moderation, refunds, config | VERIFIED (2026-10-25 `AdminDomainCrudCoverageTest` 2/2: all 14 mapped domains pinned to live read+write routes; centers honestly absent — no entity exists; schedules provider-owned with object scoping) |
| ADMIN-002 | Granular permissions are enforced | Route gate + backend check + ownership + state transition + audit | VERIFIED (2026-10-25 sweep: route gates + catalog/policy token truth + object-level probes + audit incl. real-bearer clients + state-machine terminality) |
| RBAC-001 | No stored-but-unenforced permission | Every referenced permission gates a real action | VERIFIED for the referenced direction (every route/policy token ∈ catalog, every admin route gated); follow-up `ADMIN-001B` tracks 67 catalog tokens referenced nowhere |

## Commerce and payments

| ID | Requirement | Acceptance | Status |
|---|---|---|---|
| PAY-001 | Server-side totals and inventory | Client totals never trusted; stock validated | VERIFIED (existing suites) |
| PAY-002 | Idempotent webhook/payment/refund handling | Replays do not double-charge or double-credit | VERIFIED (cycle 012: a failed attempt that moved no money is re-attempted on the same payment row under the same key — no double debit, the amount is pinned to the original; `PaymentRetryAfterFailureTest` 4/4) |
| PAY-003 | Honest gateway configuration | Missing credentials fail closed; no simulated production success | VERIFIED for mock/manual paths; live gateways BLOCKED |
| PAY-004 | The UI never claims a payment that did not happen | The success screen appears only when the server confirms `status = succeeded`; a failed charge is reported as failed | VERIFIED (cycle 012: the checkout accepts only a confirmed success, e2e checkout journey 3/3) |
| WALLET-001 | A user can top up their wallet and see the new balance | Deposit success is confirmed by a toast carrying the new balance, the ledger row appears on the page and `GET /api/wallet/available` moves by exactly the deposited amount | VERIFIED (cycle 013 e2e wallet journey 3/3 × 3 projects) |

## External constraints

| ID | Constraint | State |
|---|---|---|
| EXT-001 | Turnstile keys unprovisioned | Fails closed in production; BLOCKED externally |
| EXT-002 | VAPID push credentials | In-app notifications live; server push BLOCKED externally |
| EXT-003 | Live FX feed | Indicative rates only; BLOCKED externally |
| EXT-004 | Reverb production cutover | Local configuration only; BLOCKED externally |
| EXT-005 | Tailwind v4 advisory | Pre-existing build-time advisory; not a runtime defect |
| EXT-006 | No payment/escrow gateway or credentials for the transport vertical | The provider's earnings are a simulated ledger (`total_earnings`); the customer is never charged and no payout is released. The vertical fails closed — BLOCKED externally |
